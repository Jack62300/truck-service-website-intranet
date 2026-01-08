/**
 * Système de Notification Push avec Mercure SSE
 * Affiche les notifications en temps réel avec son et toast
 */

class NotificationPush {
    constructor() {
        this.eventSource = null;
        this.shownNotifications = new Set();
        this.audio = null;
        this.audioReady = false;
        this.mercureUrl = null;

        // Initialiser le son avec fallback
        this.initAudio();
        this.init();
    }

    async initAudio() {
        try {
            // Essayer d'abord notification.mp3
            const audio = new Audio('/sounds/notification.mp3');
            audio.volume = 0.5;

            // Tester si le fichier existe
            await new Promise((resolve, reject) => {
                audio.addEventListener('canplaythrough', resolve, { once: true });
                audio.addEventListener('error', reject, { once: true });
                audio.load();
            });

            this.audio = audio;
            this.audioReady = true;
            console.log('Son de notification chargé avec succès');
        } catch (error) {
            console.warn('notification.mp3 introuvable, tentative avec sos.mp3 en fallback');

            try {
                // Fallback sur sos.mp3
                const fallbackAudio = new Audio('/sounds/sos.mp3');
                fallbackAudio.volume = 0.3;

                await new Promise((resolve, reject) => {
                    fallbackAudio.addEventListener('canplaythrough', resolve, { once: true });
                    fallbackAudio.addEventListener('error', reject, { once: true });
                    fallbackAudio.load();
                });

                this.audio = fallbackAudio;
                this.audioReady = true;
                console.log('Son de notification chargé (fallback sos.mp3)');
            } catch (fallbackError) {
                console.error('Aucun fichier son disponible. Veuillez ajouter notification.mp3 dans /public/sounds/');
                this.audioReady = false;
            }
        }
    }

    init() {
        // Créer le conteneur de toasts s'il n'existe pas
        if (!document.getElementById('notification-toast-container')) {
            const container = document.createElement('div');
            container.id = 'notification-toast-container';
            container.className = 'notification-toast-container';
            document.body.appendChild(container);
        }

        // Charger les notifications au démarrage
        this.checkNotifications();

        // Démarrer Mercure SSE
        this.startMercure();
    }

    async startMercure() {
        try {
            // Récupérer l'URL Mercure depuis l'API
            const response = await fetch('/admin/notifications/api/mercure-url');
            const data = await response.json();

            if (data.success && data.url) {
                this.mercureUrl = data.url;
                this.subscribeToMercure();
            } else {
                console.error('Impossible de récupérer l\'URL Mercure');
                // Fallback sur polling
                this.startPollingFallback();
            }
        } catch (error) {
            console.error('Erreur lors de la configuration Mercure:', error);
            // Fallback sur polling
            this.startPollingFallback();
        }
    }

    subscribeToMercure() {
        const url = new URL(this.mercureUrl);
        url.searchParams.append('topic', 'notifications');

        this.eventSource = new EventSource(url);

        this.eventSource.onmessage = (event) => {
            try {
                const notification = JSON.parse(event.data);
                if (!this.shownNotifications.has(notification.id)) {
                    this.showNotification(notification);
                    this.shownNotifications.add(notification.id);
                    this.playSound();
                }
            } catch (error) {
                console.error('Erreur lors du traitement de la notification:', error);
            }
        };

        this.eventSource.onerror = (error) => {
            console.error('Erreur Mercure SSE:', error);
            this.eventSource.close();

            // Tentative de reconnexion après 5 secondes
            setTimeout(() => {
                console.log('Tentative de reconnexion Mercure...');
                this.subscribeToMercure();
            }, 5000);
        };
    }

    startPollingFallback() {
        console.log('Fallback: Utilisation du polling AJAX');
        this.pollingInterval = setInterval(() => {
            this.checkNotifications();
        }, 5000);
    }

    async checkNotifications() {
        try {
            const response = await fetch('/admin/notifications/api/unread');
            const data = await response.json();

            if (data.success && data.notifications.length > 0) {
                data.notifications.forEach(notification => {
                    if (!this.shownNotifications.has(notification.id)) {
                        this.showNotification(notification);
                        this.shownNotifications.add(notification.id);
                        this.playSound();
                    }
                });
            }
        } catch (error) {
            console.error('Erreur lors de la récupération des notifications:', error);
        }
    }

    showNotification(notification) {
        const container = document.getElementById('notification-toast-container');

        const toast = document.createElement('div');
        const niveau = notification.niveau || 'information';
        toast.className = `notification-toast toast-${niveau}`;
        toast.setAttribute('data-notification-id', notification.id);

        // Déterminer l'icône et le titre selon le niveau
        let icon = 'fa-bell';
        let title = 'Nouvelle Notification';

        switch (niveau) {
            case 'urgent':
                icon = 'fa-exclamation-triangle';
                title = 'URGENT';
                break;
            case 'consigne':
                icon = 'fa-clipboard-list';
                title = 'Consigne';
                break;
            case 'rappel':
                icon = 'fa-clock';
                title = 'Rappel';
                break;
            case 'information':
            default:
                icon = 'fa-info-circle';
                title = 'Information';
                break;
        }

        toast.innerHTML = `
            <div class="notification-toast-header">
                <i class="fas ${icon}"></i>
                <strong>${title}</strong>
            </div>
            <div class="notification-toast-body">
                ${this.escapeHtml(notification.message)}
            </div>
            <div class="notification-toast-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">${this.formatTime(notification.createdAt)}</small>
                    <button type="button" class="notification-toast-mark-read btn btn-sm" aria-label="Marquer comme vue">
                        <i class="fas fa-check"></i> Vue
                    </button>
                </div>
            </div>
        `;

        // Animation d'entrée
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        container.appendChild(toast);

        // Forcer le reflow pour l'animation
        toast.offsetHeight;

        // Animer l'entrée
        requestAnimationFrame(() => {
            toast.style.transition = 'all 0.3s ease';
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        });

        // Bouton "Vue"
        const markReadBtn = toast.querySelector('.notification-toast-mark-read');
        markReadBtn.addEventListener('click', () => {
            this.closeToast(toast, notification.id);
        });
    }

    async closeToast(toast, notificationId) {
        // Animer la sortie
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';

        // Attendre la fin de l'animation
        await new Promise(resolve => setTimeout(resolve, 300));

        // Retirer du DOM
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }

        // Marquer comme lue côté serveur
        try {
            await fetch(`/admin/notifications/api/${notificationId}/mark-read`, {
                method: 'POST',
            });
        } catch (error) {
            console.error('Erreur lors du marquage comme lu:', error);
        }
    }

    playSound() {
        if (!this.audioReady || !this.audio) {
            console.warn('Son non disponible ou non chargé');
            return;
        }

        // Jouer le son seulement si l'utilisateur a interagi avec la page
        // Réinitialiser le son au début pour permettre plusieurs lectures
        this.audio.currentTime = 0;
        this.audio.play().catch(e => {
            console.log('Son bloqué par le navigateur (interaction utilisateur requise):', e);
        });
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    formatTime(dateString) {
        const date = new Date(dateString.replace(' ', 'T'));
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);

        if (diffMins < 1) {
            return 'À l\'instant';
        } else if (diffMins < 60) {
            return `Il y a ${diffMins} min`;
        } else if (diffMins < 1440) {
            const hours = Math.floor(diffMins / 60);
            return `Il y a ${hours}h`;
        } else {
            return date.toLocaleString('fr-FR', {
                day: '2-digit',
                month: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    }

    destroy() {
        if (this.eventSource) {
            this.eventSource.close();
        }
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
    }
}

// Initialiser au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
    window.notificationPush = new NotificationPush();
});

// Nettoyer au déchargement
window.addEventListener('beforeunload', () => {
    if (window.notificationPush) {
        window.notificationPush.destroy();
    }
});
