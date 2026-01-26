/**
 * Firebase Cloud Messaging Service Worker
 * Gère la réception des notifications push en arrière-plan
 */

// Import Firebase scripts
importScripts('https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js');

// Configuration Firebase (sera remplacée par les vraies valeurs)
const firebaseConfig = {
    apiKey: self.FIREBASE_API_KEY || '',
    authDomain: self.FIREBASE_AUTH_DOMAIN || '',
    projectId: self.FIREBASE_PROJECT_ID || '',
    storageBucket: self.FIREBASE_STORAGE_BUCKET || '',
    messagingSenderId: self.FIREBASE_SENDER_ID || '',
    appId: self.FIREBASE_APP_ID || '',
};

// Initialiser Firebase seulement si configuré
let messaging = null;
try {
    if (firebaseConfig.messagingSenderId) {
        firebase.initializeApp(firebaseConfig);
        messaging = firebase.messaging();
    }
} catch (e) {
    console.log('Firebase non configuré:', e);
}

// Gestion des notifications en arrière-plan
if (messaging) {
    messaging.onBackgroundMessage((payload) => {
        console.log('[SW] Message reçu en arrière-plan:', payload);

        const notificationTitle = payload.notification?.title || '🚨 Alerte';
        const notificationOptions = {
            body: payload.notification?.body || 'Nouvelle alerte',
            icon: payload.notification?.icon || '/images/icons/emergency-icon.png',
            badge: '/images/icons/badge-icon.png',
            tag: payload.data?.tag || 'emergency-alert',
            requireInteraction: true,
            vibrate: [200, 100, 200, 100, 200],
            data: payload.data || {},
            actions: [
                {
                    action: 'view',
                    title: 'Voir',
                    icon: '/images/icons/view-icon.png'
                },
                {
                    action: 'maps',
                    title: 'Google Maps',
                    icon: '/images/icons/maps-icon.png'
                }
            ]
        };

        return self.registration.showNotification(notificationTitle, notificationOptions);
    });
}

// Gestion du clic sur la notification
self.addEventListener('notificationclick', (event) => {
    console.log('[SW] Clic sur notification:', event);

    event.notification.close();

    const data = event.notification.data || {};
    let urlToOpen = '/admin/emergency-alerts';

    // Si action Google Maps et coordonnées disponibles
    if (event.action === 'maps' && data.mapsUrl) {
        urlToOpen = data.mapsUrl;
    } else if (data.url) {
        urlToOpen = data.url;
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            // Chercher une fenêtre existante
            for (const client of clientList) {
                if (client.url.includes('/admin') && 'focus' in client) {
                    client.postMessage({
                        type: 'NOTIFICATION_CLICK',
                        data: data
                    });
                    return client.focus();
                }
            }
            // Sinon ouvrir une nouvelle fenêtre
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});

// Gestion de la fermeture de notification
self.addEventListener('notificationclose', (event) => {
    console.log('[SW] Notification fermée:', event.notification.tag);
});

// Installation du service worker
self.addEventListener('install', (event) => {
    console.log('[SW] Service Worker installé');
    self.skipWaiting();
});

// Activation du service worker
self.addEventListener('activate', (event) => {
    console.log('[SW] Service Worker activé');
    event.waitUntil(clients.claim());
});

// Message depuis la page principale
self.addEventListener('message', (event) => {
    console.log('[SW] Message reçu:', event.data);

    if (event.data && event.data.type === 'FIREBASE_CONFIG') {
        // Recevoir la configuration Firebase depuis la page
        self.FIREBASE_API_KEY = event.data.config.apiKey;
        self.FIREBASE_AUTH_DOMAIN = event.data.config.authDomain;
        self.FIREBASE_PROJECT_ID = event.data.config.projectId;
        self.FIREBASE_STORAGE_BUCKET = event.data.config.storageBucket;
        self.FIREBASE_SENDER_ID = event.data.config.messagingSenderId;
        self.FIREBASE_APP_ID = event.data.config.appId;
    }
});
