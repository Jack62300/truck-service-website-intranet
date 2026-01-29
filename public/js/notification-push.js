/**
 * Système de Notification Push avec Mercure SSE
 * Affiche les notifications en temps réel avec son et toast
 */

class NotificationPush {
    constructor() {
        this.eventSource = null;
        this.shownNotifications = new Set();
        this.shownSOSAlerts = new Set();
        this.audio = null;
        this.sosAudio = null;
        this.audioReady = false;
        this.sosAudioReady = false;
        this.sosAudioInterval = null;
        this.mercureUrl = null;

        // Initialiser les sons
        this.initAudio();
        this.init();
    }

    async initAudio() {
        // Charger le son de notification normale
        try {
            const audio = new Audio('/sounds/notification.mp3');
            audio.volume = 0.5;

            await new Promise((resolve, reject) => {
                audio.addEventListener('canplaythrough', resolve, { once: true });
                audio.addEventListener('error', reject, { once: true });
                audio.load();
            });

            this.audio = audio;
            this.audioReady = true;
            console.log('Son de notification chargé avec succès');
        } catch (error) {
            console.warn('notification.mp3 introuvable');
            this.audioReady = false;
        }

        // Charger le son SOS
        try {
            const sosAudio = new Audio('/sounds/sos.mp3');
            sosAudio.volume = 0.7;
            sosAudio.loop = false; // On va gérer la boucle manuellement

            await new Promise((resolve, reject) => {
                sosAudio.addEventListener('canplaythrough', resolve, { once: true });
                sosAudio.addEventListener('error', reject, { once: true });
                sosAudio.load();
            });

            this.sosAudio = sosAudio;
            this.sosAudioReady = true;
            console.log('Son SOS chargé avec succès');
        } catch (error) {
            console.error('sos.mp3 introuvable. Les alertes SOS n\'auront pas de son.');
            this.sosAudioReady = false;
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

        // Toujours démarrer le polling (fiable, fonctionne sans Mercure)
        this.startPolling();

        // Tenter aussi Mercure SSE pour du vrai temps réel
        this.startMercure();
    }

    async startMercure() {
        try {
            const response = await fetch('/admin/notifications/api/mercure-url');
            const data = await response.json();

            if (data.success && data.url) {
                this.mercureUrl = data.url;
                this.subscribeToMercure();
            }
            // Polling est déjà actif, pas besoin de fallback
        } catch (error) {
            console.log('Mercure non disponible, polling actif');
        }
    }

    subscribeToMercure() {
        const url = new URL(this.mercureUrl);
        url.searchParams.append('topic', 'notifications');

        this.eventSource = new EventSource(url);

        this.eventSource.onmessage = (event) => {
            try {
                const notification = JSON.parse(event.data);

                // Vérifier si c'est une alerte SOS
                if (notification.type === 'sos') {
                    const sosId = `sos_${notification.id}`;
                    if (!this.shownSOSAlerts.has(sosId)) {
                        this.showSOSAlert(notification);
                        this.shownSOSAlerts.add(sosId);
                        this.startSOSSound();
                    }
                // Vérifier si c'est une alerte d'urgence QR Code
                } else if (notification.type === 'emergency_qr') {
                    const emergencyId = `emergency_qr_${notification.id}`;
                    if (!this.shownSOSAlerts.has(emergencyId)) {
                        this.showEmergencyQrAlert(notification);
                        this.shownSOSAlerts.add(emergencyId);
                        this.startSOSSound();
                    }
                } else {
                    // Notification normale
                    if (!this.shownNotifications.has(notification.id)) {
                        this.showNotification(notification);
                        this.shownNotifications.add(notification.id);
                        this.playSound();
                    }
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

    startPolling() {
        // Polling toujours actif pour garantir la réception des notifications
        if (this.pollingInterval) return; // Éviter les doublons
        this.pollingInterval = setInterval(() => {
            this.checkNotifications();
        }, 5000);
    }

    async checkNotifications() {
        // Lancer les 3 vérifications en parallèle et indépendamment
        const checks = [
            this.checkRegularNotifications(),
            this.checkSOSAlerts(),
            this.checkEmergencyQrAlerts(),
        ];
        await Promise.allSettled(checks);
    }

    async checkRegularNotifications() {
        try {
            const response = await fetch('/admin/notifications/api/unread');
            if (!response.ok) return;
            const data = await response.json();

            if (data.success && data.notifications && data.notifications.length > 0) {
                data.notifications.forEach(notification => {
                    if (!this.shownNotifications.has(notification.id)) {
                        this.showNotification(notification);
                        this.shownNotifications.add(notification.id);
                        this.playSound();
                    }
                });
            }
        } catch (e) { /* silently ignore */ }
    }

    async checkSOSAlerts() {
        try {
            const response = await fetch('/sos/api/unread');
            if (!response.ok) return;
            const data = await response.json();

            if (data.success && data.alerts && data.alerts.length > 0) {
                data.alerts.forEach(alert => {
                    const sosId = `sos_${alert.id}`;
                    if (!this.shownSOSAlerts.has(sosId)) {
                        this.showSOSAlert(alert);
                        this.shownSOSAlerts.add(sosId);
                        this.startSOSSound();
                    }
                });
            }
        } catch (e) { /* silently ignore */ }
    }

    async checkEmergencyQrAlerts() {
        try {
            const response = await fetch('/admin/emergency-alerts/api/unread');
            if (!response.ok) return;
            const data = await response.json();

            if (data.success && data.alerts && data.alerts.length > 0) {
                data.alerts.forEach(alert => {
                    const emergencyId = `emergency_qr_${alert.id}`;
                    if (!this.shownSOSAlerts.has(emergencyId)) {
                        this.showEmergencyQrAlert(alert);
                        this.shownSOSAlerts.add(emergencyId);
                        this.startSOSSound();
                    }
                });
            }
        } catch (e) { /* silently ignore */ }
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

    showSOSAlert(alert) {
        const agentName = alert.triggeredBy
            ? `${alert.triggeredBy.prenom} ${alert.triggeredBy.nom}`
            : 'Inconnu';

        let mapHtml = '';
        if (alert.hasLocation && alert.location) {
            const lat = parseFloat(alert.location.latitude);
            const lon = parseFloat(alert.location.longitude);
            const accuracy = alert.location.accuracy;
            const bbox = `${lon - 0.005},${lat - 0.005},${lon + 0.005},${lat + 0.005}`;
            mapHtml = this.buildMapHtml(lat, lon, accuracy, bbox);
        }

        const overlay = this.createAlertModal({
            type: 'sos',
            icon: 'fa-exclamation-triangle',
            badge: 'ALERTE SOS',
            title: this.escapeHtml(alert.message),
            time: this.formatTime(alert.createdAt),
            infoRows: `
                <div class="sos-modal-info-row">
                    <div class="sos-modal-info-icon agent"><i class="fas fa-user-shield"></i></div>
                    <div>
                        <div class="sos-modal-info-label">Agent</div>
                        <div class="sos-modal-info-value">${this.escapeHtml(agentName)}</div>
                    </div>
                </div>
            `,
            mapHtml,
            alertId: alert.id,
            closeMethod: 'closeSOSModal',
        });

        document.body.appendChild(overlay);
    }

    showEmergencyQrAlert(alert) {
        let mapHtml = '';
        if (alert.hasLocation && alert.location) {
            const lat = parseFloat(alert.location.latitude);
            const lon = parseFloat(alert.location.longitude);
            const accuracy = alert.location.accuracy;
            const bbox = `${lon - 0.005},${lat - 0.005},${lon + 0.005},${lat + 0.005}`;
            mapHtml = this.buildMapHtml(lat, lon, accuracy, bbox);
        }

        let infoRows = `
            <div class="sos-modal-info-row">
                <div class="sos-modal-info-icon zone"><i class="fas fa-map-marker-alt"></i></div>
                <div>
                    <div class="sos-modal-info-label">Zone</div>
                    <div class="sos-modal-info-value">${this.escapeHtml(alert.zoneName || '')}</div>
                </div>
            </div>
        `;

        if (alert.reason) {
            infoRows += `
                <div class="sos-modal-info-row">
                    <div class="sos-modal-info-icon reason"><i class="fas fa-comment-alt"></i></div>
                    <div>
                        <div class="sos-modal-info-label">Raison</div>
                        <div class="sos-modal-info-value">${this.escapeHtml(alert.reason)}</div>
                    </div>
                </div>
            `;
        }

        const overlay = this.createAlertModal({
            type: 'qr',
            icon: 'fa-qrcode',
            badge: 'ALERTE QR CODE',
            title: this.escapeHtml(alert.message),
            time: this.formatTime(alert.createdAt),
            infoRows,
            mapHtml,
            alertId: alert.id,
            closeMethod: 'closeEmergencyQrModal',
        });

        document.body.appendChild(overlay);
    }

    createAlertModal({ type, icon, badge, title, time, infoRows, mapHtml, alertId, closeMethod }) {
        const overlay = document.createElement('div');
        overlay.className = 'sos-overlay';
        overlay.setAttribute('data-alert-id', alertId);
        overlay.setAttribute('data-alert-type', type);

        const typeClass = type === 'sos' ? 'sos-type' : 'qr-type';

        overlay.innerHTML = `
            <div class="sos-overlay-bg"></div>
            <div class="sos-modal">
                <div class="sos-modal-stripe"></div>
                <div class="sos-modal-header">
                    <div class="sos-modal-icon ${typeClass}">
                        <i class="fas ${icon}"></i>
                    </div>
                    <div class="sos-modal-title-wrap">
                        <div class="sos-modal-badge ${typeClass}">
                            <span class="sos-modal-badge-dot"></span>
                            ${badge}
                        </div>
                        <div class="sos-modal-title">${title}</div>
                    </div>
                    <div class="sos-modal-time">${time}</div>
                </div>
                <div class="sos-modal-body">
                    <div class="sos-modal-info-grid">
                        ${infoRows}
                    </div>
                    ${mapHtml}
                </div>
                <div class="sos-modal-footer">
                    <div class="sos-modal-footer-time"><i class="fas fa-clock"></i> ${time}</div>
                    <button type="button" class="sos-modal-btn-ack">
                        <i class="fas fa-check-circle"></i> J'ai vu
                    </button>
                </div>
            </div>
        `;

        const btn = overlay.querySelector('.sos-modal-btn-ack');
        btn.addEventListener('click', () => {
            this[closeMethod](overlay, alertId);
        });

        return overlay;
    }

    buildMapHtml(lat, lon, accuracy, bbox) {
        return `
            <div class="sos-modal-map">
                <div class="sos-modal-map-header">
                    <div class="sos-modal-map-title">
                        <i class="fas fa-satellite"></i> Position GPS
                    </div>
                    ${accuracy ? `<span class="sos-modal-map-accuracy">\u00b1${accuracy}m</span>` : ''}
                </div>
                <iframe
                    src="https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${lat},${lon}"
                    frameborder="0" scrolling="no" loading="eager">
                </iframe>
                <a href="https://www.google.com/maps?q=${lat},${lon}" target="_blank" class="sos-modal-map-link">
                    <i class="fas fa-external-link-alt"></i> Ouvrir dans Google Maps
                </a>
            </div>
        `;
    }

    async closeEmergencyQrModal(overlay, alertId) {
        this.stopSOSSound();

        overlay.style.opacity = '0';
        overlay.style.transition = 'opacity 0.3s ease';

        try {
            await fetch(`/admin/emergency-alerts/api/${alertId}/mark-read`, { method: 'POST' });
        } catch (e) {}

        this.shownSOSAlerts.add(`emergency_qr_${alertId}`);

        await new Promise(r => setTimeout(r, 300));
        if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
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

    async closeSOSModal(overlay, alertId) {
        this.stopSOSSound();

        overlay.style.opacity = '0';
        overlay.style.transition = 'opacity 0.3s ease';

        try {
            await fetch(`/sos/api/${alertId}/mark-read`, { method: 'POST' });
            this.shownSOSAlerts.add(`sos_${alertId}`);
        } catch (e) {}

        await new Promise(r => setTimeout(r, 300));
        if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
    }

    startSOSSound() {
        if (!this.sosAudioReady || !this.sosAudio) {
            console.warn('Son SOS non disponible');
            return;
        }

        // Arrêter le son s'il est déjà en cours
        this.stopSOSSound();

        // Fonction pour jouer le son en boucle
        const playSOS = () => {
            this.sosAudio.currentTime = 0;
            this.sosAudio.play().catch(e => {
                console.log('Son SOS bloqué par le navigateur:', e);
            });
        };

        // Jouer immédiatement
        playSOS();

        // Rejouer toutes les 3 secondes (ajuster selon la durée de sos.mp3)
        this.sosAudioInterval = setInterval(playSOS, 3000);
    }

    stopSOSSound() {
        if (this.sosAudioInterval) {
            clearInterval(this.sosAudioInterval);
            this.sosAudioInterval = null;
        }

        if (this.sosAudio) {
            this.sosAudio.pause();
            this.sosAudio.currentTime = 0;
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
        // Arrêter le son SOS si en cours
        this.stopSOSSound();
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
