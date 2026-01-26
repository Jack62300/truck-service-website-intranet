/**
 * Gestion des notifications push Firebase Cloud Messaging
 */

class PushNotificationManager {
    constructor() {
        this.messaging = null;
        this.currentToken = null;
        this.isSubscribed = false;
        this.config = null;

        this.init();
    }

    async init() {
        // Vérifier le support
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            console.log('Push notifications non supportées');
            this.updateUI('unsupported');
            return;
        }

        // Charger la configuration Firebase
        try {
            const response = await fetch('/admin/push/config');
            const data = await response.json();

            if (!data.success || !data.senderId) {
                console.log('FCM non configuré côté serveur');
                this.updateUI('not-configured');
                return;
            }

            this.config = {
                apiKey: data.apiKey || '',
                authDomain: data.authDomain || '',
                projectId: data.projectId || '',
                storageBucket: data.storageBucket || '',
                messagingSenderId: data.senderId,
                appId: data.appId || '',
            };

            await this.initFirebase();
        } catch (e) {
            console.error('Erreur chargement config FCM:', e);
            this.updateUI('error');
        }
    }

    async initFirebase() {
        // Charger Firebase SDK dynamiquement
        if (typeof firebase === 'undefined') {
            await this.loadScript('https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js');
            await this.loadScript('https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js');
        }

        try {
            // Initialiser Firebase
            if (!firebase.apps.length) {
                firebase.initializeApp(this.config);
            }

            this.messaging = firebase.messaging();

            // Enregistrer le service worker
            const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
            console.log('Service Worker enregistré:', registration.scope);

            // Envoyer la config au service worker
            if (registration.active) {
                registration.active.postMessage({
                    type: 'FIREBASE_CONFIG',
                    config: this.config
                });
            }

            // Vérifier l'état actuel de l'abonnement
            await this.checkSubscriptionStatus();

            // Gérer les messages en premier plan
            this.messaging.onMessage((payload) => {
                console.log('Message FCM reçu:', payload);
                this.showForegroundNotification(payload);
            });

        } catch (e) {
            console.error('Erreur initialisation Firebase:', e);
            this.updateUI('error');
        }
    }

    loadScript(src) {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    async checkSubscriptionStatus() {
        try {
            const permission = Notification.permission;

            if (permission === 'granted') {
                // Essayer de récupérer le token existant
                const token = await this.messaging.getToken({
                    vapidKey: this.config.vapidPublicKey
                });

                if (token) {
                    this.currentToken = token;
                    this.isSubscribed = true;
                    this.updateUI('subscribed');
                } else {
                    this.updateUI('not-subscribed');
                }
            } else if (permission === 'denied') {
                this.updateUI('blocked');
            } else {
                this.updateUI('not-subscribed');
            }
        } catch (e) {
            console.error('Erreur vérification abonnement:', e);
            this.updateUI('not-subscribed');
        }
    }

    async subscribe() {
        try {
            // Demander la permission
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                console.log('Permission refusée');
                this.updateUI('blocked');
                return false;
            }

            // Obtenir le token FCM
            const token = await this.messaging.getToken({
                vapidKey: this.config.vapidPublicKey
            });

            if (!token) {
                throw new Error('Impossible d\'obtenir le token FCM');
            }

            // Envoyer le token au serveur
            const response = await fetch('/admin/push/subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    token: token,
                    endpoint: token,
                }),
            });

            const data = await response.json();

            if (data.success) {
                this.currentToken = token;
                this.isSubscribed = true;
                this.updateUI('subscribed');
                this.showToast('Notifications activées', 'success');
                return true;
            } else {
                throw new Error(data.error || 'Erreur serveur');
            }
        } catch (e) {
            console.error('Erreur abonnement:', e);
            this.showToast('Erreur: ' + e.message, 'error');
            return false;
        }
    }

    async unsubscribe() {
        try {
            if (this.currentToken) {
                // Désabonner côté serveur
                await fetch('/admin/push/unsubscribe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        token: this.currentToken,
                    }),
                });

                // Supprimer le token
                await this.messaging.deleteToken();
            }

            this.currentToken = null;
            this.isSubscribed = false;
            this.updateUI('not-subscribed');
            this.showToast('Notifications désactivées', 'info');
            return true;
        } catch (e) {
            console.error('Erreur désabonnement:', e);
            this.showToast('Erreur: ' + e.message, 'error');
            return false;
        }
    }

    async testNotification() {
        if (!this.currentToken) {
            this.showToast('Veuillez d\'abord activer les notifications', 'warning');
            return;
        }

        try {
            const response = await fetch('/admin/push/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    token: this.currentToken,
                }),
            });

            const data = await response.json();

            if (data.success) {
                this.showToast('Notification de test envoyée', 'success');
            } else {
                this.showToast('Erreur: ' + (data.message || 'Échec'), 'error');
            }
        } catch (e) {
            this.showToast('Erreur: ' + e.message, 'error');
        }
    }

    showForegroundNotification(payload) {
        // Afficher une notification même quand l'app est au premier plan
        const notification = payload.notification;
        const data = payload.data || {};

        if (Notification.permission === 'granted') {
            const n = new Notification(notification.title, {
                body: notification.body,
                icon: notification.icon || '/images/icons/emergency-icon.png',
                tag: data.tag || 'fcm-notification',
                requireInteraction: true,
                vibrate: [200, 100, 200, 100, 200],
                data: data,
            });

            n.onclick = () => {
                n.close();
                if (data.url) {
                    window.location.href = data.url;
                }
            };
        }

        // Déclencher aussi le système de notification existant si disponible
        if (window.notificationPush && data.type === 'emergency_qr') {
            window.notificationPush.showEmergencyQrAlert({
                id: data.alertId,
                zoneName: data.zoneName,
                message: notification.body,
                hasLocation: !!data.latitude,
                location: data.latitude ? {
                    latitude: data.latitude,
                    longitude: data.longitude,
                    accuracy: data.accuracy,
                } : null,
                createdAt: new Date().toISOString(),
            });
        }
    }

    updateUI(state) {
        const container = document.getElementById('push-notification-settings');
        if (!container) return;

        const btn = container.querySelector('.push-toggle-btn');
        const status = container.querySelector('.push-status');
        const testBtn = container.querySelector('.push-test-btn');

        if (!btn || !status) return;

        switch (state) {
            case 'unsupported':
                status.textContent = 'Non supporté par ce navigateur';
                status.className = 'push-status text-warning';
                btn.style.display = 'none';
                break;

            case 'not-configured':
                status.textContent = 'Non configuré';
                status.className = 'push-status text-muted';
                btn.style.display = 'none';
                break;

            case 'blocked':
                status.textContent = 'Bloqué - Autorisez dans les paramètres du navigateur';
                status.className = 'push-status text-danger';
                btn.textContent = 'Bloqué';
                btn.disabled = true;
                break;

            case 'subscribed':
                status.textContent = 'Activé';
                status.className = 'push-status text-success';
                btn.textContent = 'Désactiver';
                btn.className = 'push-toggle-btn btn btn-outline-danger btn-sm';
                btn.disabled = false;
                btn.onclick = () => this.unsubscribe();
                if (testBtn) {
                    testBtn.style.display = 'inline-block';
                    testBtn.onclick = () => this.testNotification();
                }
                break;

            case 'not-subscribed':
            default:
                status.textContent = 'Désactivé';
                status.className = 'push-status text-muted';
                btn.textContent = 'Activer les notifications';
                btn.className = 'push-toggle-btn btn btn-primary btn-sm';
                btn.disabled = false;
                btn.onclick = () => this.subscribe();
                if (testBtn) testBtn.style.display = 'none';
                break;

            case 'error':
                status.textContent = 'Erreur de configuration';
                status.className = 'push-status text-danger';
                btn.style.display = 'none';
                break;
        }
    }

    showToast(message, type = 'info') {
        // Utiliser le système de toast existant si disponible
        const container = document.getElementById('notification-toast-container') ||
                         document.querySelector('.toast-container');

        if (!container) {
            alert(message);
            return;
        }

        const toast = document.createElement('div');
        toast.className = `notification-toast toast-${type}`;
        toast.innerHTML = `
            <div class="notification-toast-body">
                ${message}
            </div>
        `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
}

// Initialiser au chargement
document.addEventListener('DOMContentLoaded', () => {
    window.pushNotificationManager = new PushNotificationManager();
});
