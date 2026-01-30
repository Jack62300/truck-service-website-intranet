/**
 * Idle Timeout Manager
 * Déconnecte automatiquement l'utilisateur après 10 minutes d'inactivité
 * Synchronisé entre onglets via localStorage
 */
(function() {
    'use strict';

    const IDLE_TIMEOUT_MS = 10 * 60 * 1000; // 10 minutes
    const WARNING_BEFORE_MS = 60 * 1000; // Avertir 1 minute avant
    const CHECK_INTERVAL_MS = 1000; // Vérifier chaque seconde
    const STORAGE_KEY = 'twv_last_activity';

    let warningShown = false;
    let warningModal = null;
    let countdownInterval = null;

    // Événements qui comptent comme activité
    const activityEvents = ['mousedown', 'mousemove', 'keydown', 'scroll', 'touchstart', 'click'];

    function getLastActivity() {
        const stored = localStorage.getItem(STORAGE_KEY);
        return stored ? parseInt(stored, 10) : Date.now();
    }

    function setLastActivity() {
        localStorage.setItem(STORAGE_KEY, Date.now().toString());
    }

    function resetTimer() {
        setLastActivity();
        if (warningShown) {
            hideWarning();
        }
    }

    function createWarningModal() {
        const modal = document.createElement('div');
        modal.id = 'idle-warning-modal';
        modal.innerHTML = `
            <div class="idle-modal-overlay"></div>
            <div class="idle-modal-content">
                <div class="idle-modal-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3>Session sur le point d'expirer</h3>
                <p>Vous serez déconnecté dans <span id="idle-countdown">60</span> secondes pour inactivité.</p>
                <button id="idle-stay-connected" class="btn btn-primary">
                    <i class="fas fa-check"></i> Rester connecté
                </button>
            </div>
        `;

        const style = document.createElement('style');
        style.textContent = `
            #idle-warning-modal {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 99999;
            }
            #idle-warning-modal.show {
                display: block;
            }
            .idle-modal-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.8);
                backdrop-filter: blur(4px);
            }
            .idle-modal-content {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: linear-gradient(145deg, #1a1d23, #2d3139);
                border: 1px solid rgba(255, 193, 7, 0.3);
                border-radius: 16px;
                padding: 40px;
                text-align: center;
                max-width: 400px;
                width: 90%;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            }
            .idle-modal-icon {
                width: 80px;
                height: 80px;
                margin: 0 auto 20px;
                background: linear-gradient(135deg, #ffc107, #ff9800);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                animation: pulse 2s infinite;
            }
            .idle-modal-icon i {
                font-size: 36px;
                color: #1a1d23;
            }
            @keyframes pulse {
                0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4); }
                50% { transform: scale(1.05); box-shadow: 0 0 0 20px rgba(255, 193, 7, 0); }
            }
            .idle-modal-content h3 {
                color: #ffc107;
                margin: 0 0 15px;
                font-size: 1.5rem;
            }
            .idle-modal-content p {
                color: #a0a4ad;
                margin: 0 0 25px;
                font-size: 1rem;
            }
            #idle-countdown {
                color: #ff5252;
                font-weight: bold;
                font-size: 1.3em;
            }
            #idle-stay-connected {
                background: linear-gradient(135deg, #4caf50, #2e7d32);
                border: none;
                padding: 12px 30px;
                font-size: 1rem;
                border-radius: 8px;
                color: white;
                cursor: pointer;
                transition: transform 0.2s, box-shadow 0.2s;
            }
            #idle-stay-connected:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(76, 175, 80, 0.3);
            }
            #idle-stay-connected i {
                margin-right: 8px;
            }
        `;

        document.head.appendChild(style);
        document.body.appendChild(modal);

        document.getElementById('idle-stay-connected').addEventListener('click', function() {
            resetTimer();
            // Faire une requête pour rafraîchir lastActivityAt côté serveur
            fetch(window.location.href, { method: 'HEAD' }).catch(() => {});
        });

        return modal;
    }

    function showWarning() {
        if (!warningModal) {
            warningModal = createWarningModal();
        }

        warningShown = true;
        warningModal.classList.add('show');

        let remainingSeconds = Math.ceil(WARNING_BEFORE_MS / 1000);
        const countdownEl = document.getElementById('idle-countdown');

        countdownInterval = setInterval(function() {
            // Revérifier localStorage : un autre onglet a peut-être reset le timer
            const idleTime = Date.now() - getLastActivity();
            if (idleTime < IDLE_TIMEOUT_MS - WARNING_BEFORE_MS) {
                // L'utilisateur est actif dans un autre onglet
                hideWarning();
                return;
            }

            remainingSeconds--;
            if (countdownEl) {
                countdownEl.textContent = Math.max(0, remainingSeconds);
            }

            if (remainingSeconds <= 0) {
                clearInterval(countdownInterval);
                logout();
            }
        }, 1000);
    }

    function hideWarning() {
        warningShown = false;
        if (warningModal) {
            warningModal.classList.remove('show');
        }
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
    }

    function logout() {
        // Envoyer l'alerte inactivité par email avant de déconnecter
        fetch('/api/inactivity-alert', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .catch(() => {})
            .finally(() => {
                window.location.href = '/logout?idle=1';
            });
    }

    function checkIdle() {
        const idleTime = Date.now() - getLastActivity();
        const timeUntilLogout = IDLE_TIMEOUT_MS - idleTime;

        if (timeUntilLogout <= 0) {
            logout();
        } else if (timeUntilLogout <= WARNING_BEFORE_MS && !warningShown) {
            showWarning();
        } else if (timeUntilLogout > WARNING_BEFORE_MS && warningShown) {
            // Un autre onglet a reset le timer → fermer le warning
            hideWarning();
        }
    }

    // Écouter les changements localStorage depuis d'autres onglets
    window.addEventListener('storage', function(e) {
        if (e.key === STORAGE_KEY && warningShown) {
            // Activité détectée dans un autre onglet
            const idleTime = Date.now() - parseInt(e.newValue, 10);
            if (idleTime < IDLE_TIMEOUT_MS - WARNING_BEFORE_MS) {
                hideWarning();
            }
        }
    });

    // Initialisation
    function init() {
        // Initialiser le timestamp
        setLastActivity();

        // Écouter les événements d'activité
        activityEvents.forEach(function(eventName) {
            document.addEventListener(eventName, resetTimer, { passive: true });
        });

        // Vérifier périodiquement l'inactivité
        setInterval(checkIdle, CHECK_INTERVAL_MS);

        console.log('[IdleTimeout] Initialized - Timeout: ' + (IDLE_TIMEOUT_MS / 1000 / 60) + ' minutes (synced across tabs)');
    }

    // Démarrer quand le DOM est prêt
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
