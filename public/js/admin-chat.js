/**
 * Admin Chat Live - Système de chat instantané pour administrateurs
 * Supporte Mercure (WebSocket) avec fallback sur polling AJAX
 */

class AdminChat {
    constructor() {
        this.chatContainer = document.getElementById('admin-chat-messages');
        this.chatForm = document.getElementById('admin-chat-form');
        this.chatInput = document.getElementById('admin-chat-input');
        this.emojiToggleBtn = document.getElementById('emoji-toggle-btn');
        this.emojiPicker = document.getElementById('emoji-picker');
        this.lastMessageId = 0;
        this.pollingInterval = null;
        this.isPolling = false;
        this.pollingDelay = 3000; // 3 secondes (fallback only)
        this.messageQueue = [];
        this.isProcessingQueue = false;
        this.eventSource = null;
        this.useMercure = false;
        this.currentUserId = null;

        if (!this.chatContainer || !this.chatForm || !this.chatInput) {
            console.warn('Admin chat elements not found');
            return;
        }

        this.init();
    }

    async init() {
        // Charger les messages initiaux
        await this.loadMessages();

        // Tenter la connexion Mercure
        await this.initMercure();

        // Si Mercure échoue, utiliser le polling
        if (!this.useMercure) {
            this.startPolling();
        }

        // Écouter le formulaire
        this.chatForm.addEventListener('submit', (e) => {
            e.preventDefault();
            this.sendMessage();
        });

        // Auto-resize du textarea
        this.chatInput.addEventListener('input', () => {
            this.chatInput.style.height = 'auto';
            this.chatInput.style.height = Math.min(this.chatInput.scrollHeight, 150) + 'px';
        });

        // Envoyer avec Ctrl+Enter
        this.chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.ctrlKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });

        // Gérer le bouton toggle emoji
        if (this.emojiToggleBtn && this.emojiPicker) {
            this.emojiToggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleEmojiPicker();
            });

            document.querySelectorAll('.emoji-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const emoji = e.currentTarget.dataset.emoji;
                    this.insertEmoji(emoji);
                    this.closeEmojiPicker();
                });
            });

            document.addEventListener('click', (e) => {
                if (!this.emojiPicker.contains(e.target) && e.target !== this.emojiToggleBtn) {
                    this.closeEmojiPicker();
                }
            });
        }
    }

    async initMercure() {
        try {
            const response = await fetch('/admin/chat/mercure-config');
            const config = await response.json();

            if (!config.enabled || !config.url) {
                console.log('Mercure not configured, using polling fallback');
                return;
            }

            this.currentUserId = config.userId;

            // Construire l'URL EventSource
            const url = new URL(config.url);
            url.searchParams.append('topic', config.topic);

            this.eventSource = new EventSource(url, { withCredentials: true });

            this.eventSource.onopen = () => {
                console.log('Mercure connected - real-time chat enabled');
                this.useMercure = true;
                this.stopPolling();
                this.updateConnectionStatus(true);
            };

            this.eventSource.onmessage = (event) => {
                try {
                    const payload = JSON.parse(event.data);
                    if (payload.type === 'new_message' && payload.data) {
                        const msg = payload.data;
                        // Ajouter isCurrentUser basé sur l'ID de l'auteur
                        msg.isCurrentUser = msg.authorId === this.currentUserId;
                        this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                        this.addMessageToChat(msg, true);
                        this.scrollToBottom(true);
                    }
                } catch (e) {
                    console.error('Mercure message parse error:', e);
                }
            };

            this.eventSource.onerror = (error) => {
                console.warn('Mercure connection error, falling back to polling');
                this.useMercure = false;
                this.updateConnectionStatus(false);
                this.eventSource.close();
                this.eventSource = null;
                this.startPolling();
            };

        } catch (error) {
            console.warn('Failed to init Mercure:', error);
        }
    }

    updateConnectionStatus(realtime) {
        const statusDot = document.querySelector('.admin-chat-status .status-dot');
        if (statusDot) {
            statusDot.style.background = realtime ? '#10b981' : '#f59e0b';
            statusDot.title = realtime ? 'Temps réel (WebSocket)' : 'Polling (3s)';
        }
    }

    toggleEmojiPicker() {
        this.emojiPicker.classList.toggle('active');
        this.emojiToggleBtn.classList.toggle('active');
    }

    closeEmojiPicker() {
        this.emojiPicker.classList.remove('active');
        this.emojiToggleBtn.classList.remove('active');
    }

    insertEmoji(emoji) {
        const start = this.chatInput.selectionStart;
        const end = this.chatInput.selectionEnd;
        const text = this.chatInput.value;

        this.chatInput.value = text.substring(0, start) + emoji + text.substring(end);

        const newPos = start + emoji.length;
        this.chatInput.setSelectionRange(newPos, newPos);
        this.chatInput.focus();

        this.chatInput.dispatchEvent(new Event('input'));
    }

    async loadMessages(lastId = 0) {
        try {
            const url = `/admin/chat/messages?lastId=${lastId}`;
            const response = await fetch(url);
            const data = await response.json();

            if (data.success && data.messages.length > 0) {
                const emptyState = this.chatContainer.querySelector('.chat-empty-state');
                if (emptyState) {
                    emptyState.remove();
                }

                data.messages.forEach(msg => {
                    this.messageQueue.push(msg);
                    this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                });

                this.processMessageQueue(lastId === 0);

                if (lastId > 0) {
                    this.scrollToBottom(true);
                }
            }
        } catch (error) {
            console.error('Erreur lors du chargement des messages:', error);
        }
    }

    async processMessageQueue(isInitialLoad = false) {
        if (this.isProcessingQueue || this.messageQueue.length === 0) {
            return;
        }

        this.isProcessingQueue = true;

        while (this.messageQueue.length > 0) {
            const msg = this.messageQueue.shift();
            this.addMessageToChat(msg, !isInitialLoad);

            if (!isInitialLoad && this.messageQueue.length > 0) {
                await new Promise(resolve => setTimeout(resolve, 50));
            }
        }

        this.isProcessingQueue = false;
    }

    startPolling() {
        if (this.pollingInterval || this.useMercure) {
            return;
        }

        console.log('Starting polling fallback');
        this.updateConnectionStatus(false);

        this.pollingInterval = setInterval(() => {
            if (!this.isPolling && !this.useMercure) {
                this.poll();
            }
        }, this.pollingDelay);
    }

    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
            this.pollingInterval = null;
        }
    }

    async poll() {
        this.isPolling = true;
        await this.loadMessages(this.lastMessageId);
        this.isPolling = false;
    }

    async sendMessage() {
        const message = this.chatInput.value.trim();

        if (!message) {
            return;
        }

        if (message.length > 1000) {
            alert('Le message est trop long (max 1000 caractères)');
            return;
        }

        try {
            const response = await fetch('/admin/chat/send', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message }),
            });

            const data = await response.json();

            if (data.success) {
                this.chatInput.value = '';
                this.chatInput.style.height = 'auto';

                // Si pas de Mercure, le message sera ajouté par la réponse ou le polling
                if (!this.useMercure && data.message) {
                    // Vérifier si le message n'existe pas déjà
                    if (!document.querySelector(`[data-message-id="${data.message.id}"]`)) {
                        this.addMessageToChat(data.message, true);
                        this.scrollToBottom(true);
                    }
                }
            } else {
                alert('Erreur: ' + (data.error || 'Impossible d\'envoyer le message'));
            }
        } catch (error) {
            console.error('Erreur lors de l\'envoi du message:', error);
            alert('Erreur de connexion');
        }
    }

    addMessageToChat(msg, animate = true) {
        if (document.querySelector(`[data-message-id="${msg.id}"]`)) {
            return;
        }

        const messageEl = document.createElement('div');
        messageEl.className = `chat-message ${msg.isCurrentUser ? 'chat-message-own' : 'chat-message-other'}`;
        messageEl.setAttribute('data-message-id', msg.id);

        const avatarEl = document.createElement('img');
        avatarEl.src = msg.authorAvatar;
        avatarEl.alt = msg.authorName;
        avatarEl.className = 'chat-avatar';

        const contentEl = document.createElement('div');
        contentEl.className = 'chat-message-content';

        const headerEl = document.createElement('div');
        headerEl.className = 'chat-message-header';

        const authorEl = document.createElement('span');
        authorEl.className = 'chat-author';
        authorEl.textContent = msg.authorName;

        const timeEl = document.createElement('span');
        timeEl.className = 'chat-time';
        timeEl.textContent = this.formatTime(msg.createdAt);

        headerEl.appendChild(authorEl);
        headerEl.appendChild(timeEl);

        const textEl = document.createElement('div');
        textEl.className = 'chat-text';
        textEl.textContent = msg.message;

        contentEl.appendChild(headerEl);
        contentEl.appendChild(textEl);

        if (!msg.isCurrentUser) {
            messageEl.appendChild(avatarEl);
        }
        messageEl.appendChild(contentEl);
        if (msg.isCurrentUser) {
            messageEl.appendChild(avatarEl);
        }

        if (animate) {
            messageEl.classList.add('fade-in');
        }

        this.chatContainer.appendChild(messageEl);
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

    scrollToBottom(smooth = true) {
        this.chatContainer.scrollTo({
            top: this.chatContainer.scrollHeight,
            behavior: smooth ? 'smooth' : 'auto'
        });
    }

    destroy() {
        this.stopPolling();
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
    }
}

// Initialiser le chat quand la page est prête
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('admin-chat-messages')) {
        window.adminChat = new AdminChat();
    }
});

// Nettoyer au déchargement
window.addEventListener('beforeunload', () => {
    if (window.adminChat) {
        window.adminChat.destroy();
    }
});
