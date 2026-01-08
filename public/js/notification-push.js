/**
 * Système de Notification Push
 * Affiche les notifications en temps réel avec son et toast
 */

class NotificationPush {
    constructor() {
        this.pollingInterval = null;
        this.pollingDelay = 5000; // 5 secondes
        this.shownNotifications = new Set();
        this.audio = new Audio('/sounds/notification.mp3');
        this.audio.volume = 0.5;

        this.init();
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

        // Démarrer le polling
        this.startPolling();
    }

    startPolling() {
        if (this.pollingInterval) {
            return;
        }

        this.pollingInterval = setInterval(() => {
            this.checkNotifications();
        }, this.pollingDelay);
    }

    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
            this.pollingInterval = null;
        }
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
        toast.className = 'notification-toast';
        toast.setAttribute('data-notification-id', notification.id);

        toast.innerHTML = `
            <div class="notification-toast-header">
                <i class="fas fa-bell"></i>
                <strong>Nouvelle Notification</strong>
                <button type="button" class="notification-toast-close" aria-label="Fermer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="notification-toast-body">
                ${this.escapeHtml(notification.message)}
            </div>
            <div class="notification-toast-footer">
                <small class="text-muted">${this.formatTime(notification.createdAt)}</small>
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

        // Bouton fermer
        const closeBtn = toast.querySelector('.notification-toast-close');
        closeBtn.addEventListener('click', () => {
            this.closeToast(toast, notification.id);
        });

        // Auto-fermeture après 10 secondes
        setTimeout(() => {
            if (toast.parentNode) {
                this.closeToast(toast, notification.id);
            }
        }, 10000);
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
        // Jouer le son seulement si l'utilisateur a interagi avec la page
        this.audio.play().catch(e => {
            console.log('Son bloqué par le navigateur:', e);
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
        this.stopPolling();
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
