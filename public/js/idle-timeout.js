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
        // Si le modal d'avertissement est affiché, ignorer l'activité
        // L'utilisateur DOIT cliquer sur le bouton pour rester connecté
        if (warningShown) {
            return;
        }
        setLastActivity();
    }

    function stayConnected() {
        setLastActivity();
        hideWarning();
    }

    function createWarningModal() {
        const modal = document.createElement('div');
        modal.id = 'idle-warning-modal';
        modal.innerHTML = `
            <div class="idle-overlay"></div>
            <div class="idle-dialog">
                <div class="idle-header">
                    <div class="idle-icon-wrapper">
                        <svg class="idle-progress-ring" viewBox="0 0 100 100">
                            <circle class="idle-progress-bg" cx="50" cy="50" r="45"/>
                            <circle class="idle-progress-bar" cx="50" cy="50" r="45" id="idle-progress"/>
                        </svg>
                        <div class="idle-icon">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                    </div>
                </div>
                <div class="idle-body">
                    <h2 class="idle-title">Session inactive</h2>
                    <p class="idle-message">Votre session expire dans</p>
                    <div class="idle-countdown-display">
                        <span class="idle-countdown-number" id="idle-countdown">60</span>
                        <span class="idle-countdown-unit">secondes</span>
                    </div>
                    <p class="idle-submessage">Cliquez ci-dessous pour rester connecté</p>
                </div>
                <div class="idle-footer">
                    <button id="idle-stay-connected" class="idle-btn">
                        <i class="fas fa-shield-alt"></i>
                        <span>Continuer ma session</span>
                    </button>
                </div>
            </div>
        `;

        const style = document.createElement('style');
        style.textContent = `
            #idle-warning-modal {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 999999;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                pointer-events: none;
                visibility: hidden;
            }

            #idle-warning-modal.show {
                display: flex;
                align-items: center;
                justify-content: center;
                pointer-events: auto;
                visibility: visible;
            }

            .idle-overlay {
                position: absolute;
                inset: 0;
                background: rgba(0, 0, 0, 0.85);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
            }

            .idle-dialog {
                position: relative;
                width: 100%;
                max-width: 380px;
                margin: 20px;
                background: #111;
                border-radius: 20px;
                overflow: hidden;
                box-shadow: 0 25px 80px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.1);
                animation: idleSlideIn 0.3s ease-out;
            }

            @keyframes idleSlideIn {
                from {
                    opacity: 0;
                    transform: scale(0.9) translateY(-20px);
                }
                to {
                    opacity: 1;
                    transform: scale(1) translateY(0);
                }
            }

            .idle-header {
                padding: 40px 40px 20px;
                display: flex;
                justify-content: center;
            }

            .idle-icon-wrapper {
                position: relative;
                width: 100px;
                height: 100px;
            }

            .idle-progress-ring {
                position: absolute;
                inset: 0;
                transform: rotate(-90deg);
            }

            .idle-progress-bg {
                fill: none;
                stroke: #222;
                stroke-width: 6;
            }

            .idle-progress-bar {
                fill: none;
                stroke: #f2c300;
                stroke-width: 6;
                stroke-linecap: round;
                stroke-dasharray: 283;
                stroke-dashoffset: 0;
                transition: stroke-dashoffset 1s linear, stroke 0.3s ease;
            }

            .idle-progress-bar.warning {
                stroke: #ef4444;
            }

            .idle-icon {
                position: absolute;
                inset: 15px;
                background: linear-gradient(145deg, #1a1a1a, #0a0a0a);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.5);
            }

            .idle-icon i {
                font-size: 28px;
                color: #f2c300;
                animation: idleIconPulse 2s ease-in-out infinite;
            }

            @keyframes idleIconPulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.1); }
            }

            .idle-body {
                padding: 10px 40px 30px;
                text-align: center;
            }

            .idle-title {
                margin: 0 0 8px;
                font-size: 1.5rem;
                font-weight: 700;
                color: #fff;
                letter-spacing: -0.02em;
            }

            .idle-message {
                margin: 0;
                font-size: 0.9rem;
                color: #888;
            }

            .idle-countdown-display {
                margin: 20px 0;
                display: flex;
                align-items: baseline;
                justify-content: center;
                gap: 8px;
            }

            .idle-countdown-number {
                font-size: 4rem;
                font-weight: 800;
                color: #f2c300;
                line-height: 1;
                font-variant-numeric: tabular-nums;
                transition: color 0.3s ease;
            }

            .idle-countdown-number.warning {
                color: #ef4444;
            }

            .idle-countdown-unit {
                font-size: 1rem;
                color: #666;
                font-weight: 500;
            }

            .idle-submessage {
                margin: 0;
                font-size: 0.8rem;
                color: #555;
            }

            .idle-footer {
                padding: 0 30px 30px;
            }

            .idle-btn {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                padding: 16px 24px;
                background: linear-gradient(145deg, #f2c300, #d4a000);
                border: none;
                border-radius: 12px;
                color: #000;
                font-size: 1rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                box-shadow: 0 4px 20px rgba(242, 195, 0, 0.3);
            }

            .idle-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 30px rgba(242, 195, 0, 0.4);
            }

            .idle-btn:active {
                transform: translateY(0);
            }

            .idle-btn i {
                font-size: 1.1rem;
            }

            @media (max-width: 480px) {
                .idle-dialog {
                    margin: 16px;
                    border-radius: 16px;
                }

                .idle-header {
                    padding: 30px 30px 15px;
                }

                .idle-icon-wrapper {
                    width: 80px;
                    height: 80px;
                }

                .idle-icon i {
                    font-size: 24px;
                }

                .idle-body {
                    padding: 10px 30px 25px;
                }

                .idle-title {
                    font-size: 1.3rem;
                }

                .idle-countdown-number {
                    font-size: 3rem;
                }

                .idle-footer {
                    padding: 0 20px 20px;
                }
            }
        `;

        document.head.appendChild(style);
        document.body.appendChild(modal);

        document.getElementById('idle-stay-connected').addEventListener('click', function() {
            stayConnected();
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
        const progressEl = document.getElementById('idle-progress');
        const circumference = 2 * Math.PI * 45; // 283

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

                // Changer la couleur si moins de 15 secondes
                if (remainingSeconds <= 15) {
                    countdownEl.classList.add('warning');
                    if (progressEl) progressEl.classList.add('warning');
                }
            }

            // Mettre à jour l'anneau de progression
            if (progressEl) {
                const progress = remainingSeconds / 60;
                const offset = circumference * (1 - progress);
                progressEl.style.strokeDashoffset = offset;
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

        // Reset les classes warning
        const countdownEl = document.getElementById('idle-countdown');
        const progressEl = document.getElementById('idle-progress');
        if (countdownEl) countdownEl.classList.remove('warning');
        if (progressEl) {
            progressEl.classList.remove('warning');
            progressEl.style.strokeDashoffset = 0;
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
