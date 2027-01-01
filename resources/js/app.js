const chatMessages = document.querySelector('[data-chat-messages]');
if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            const registration = await navigator.serviceWorker.register('/sw.js');

            // When a new SW is waiting, send SKIP_WAITING so it activates immediately,
            // then reload once to serve the latest cached assets.
            registration.addEventListener('updatefound', () => {
                const newWorker = registration.installing;
                if (!newWorker) return;
                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                        newWorker.postMessage({ type: 'SKIP_WAITING' });
                        navigator.serviceWorker.addEventListener('controllerchange', () => {
                            window.location.reload();
                        }, { once: true });
                    }
                });
            });
        } catch (_e) {
            // SW registration failed — not critical, app still works.
        }
    });
}
const nearMeButton = document.querySelector('[data-near-me]');
const browserNotificationButton = document.querySelector('[data-browser-notification]');
const mobileMenuButton = document.querySelector('[data-mobile-menu-button]');
const mobileMenu = document.querySelector('[data-mobile-menu]');

if (mobileMenuButton && mobileMenu) {
    const closeMenu = () => {
        mobileMenu.classList.add('hidden');
        mobileMenuButton.setAttribute('aria-expanded', 'false');
    };

    mobileMenuButton.addEventListener('click', () => {
        const isOpen = mobileMenuButton.getAttribute('aria-expanded') === 'true';
        mobileMenuButton.setAttribute('aria-expanded', String(!isOpen));
        mobileMenu.classList.toggle('hidden', isOpen);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileMenuButton.getAttribute('aria-expanded') === 'true') {
            closeMenu();
            mobileMenuButton.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (mobileMenuButton.getAttribute('aria-expanded') !== 'true') return;
        if (mobileMenu.contains(event.target) || mobileMenuButton.contains(event.target)) return;
        closeMenu();
    });
}

if (browserNotificationButton) {
    browserNotificationButton.addEventListener('click', async () => {
        if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            return;
        }
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') return;
        const registration = await navigator.serviceWorker.ready;
        const keyResponse = await fetch('/notifications/vapid-public-key', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const { publicKey } = await keyResponse.json();
        if (!publicKey) return;
        const urlBase64ToUint8Array = (base64String) => {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const raw = window.atob(base64);
            return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)));
        };
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(publicKey),
        });
        await fetch('/notifications/push-subscriptions', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify(subscription.toJSON()),
            credentials: 'same-origin',
        });
    });
}

if ('Notification' in window && Notification.permission === 'granted') {
    let lastUnreadCount = Number(document.querySelector('[data-unread-count]')?.dataset.unreadCount ?? 0);
    setInterval(async () => {
        const response = await fetch('/notifications/unread-count', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).catch(() => null);
        if (!response?.ok) return;
        const data = await response.json();
        if (data.count > lastUnreadCount) {
            new Notification('Jajanin Aja', { body: 'Ada notifikasi baru.' });
        }
        lastUnreadCount = data.count;
    }, 15000);
}

if (nearMeButton) {
    nearMeButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            return;
        }

        navigator.geolocation.getCurrentPosition((position) => {
            document.querySelector('[data-location-lat]').value = String(position.coords.latitude);
            document.querySelector('[data-location-lng]').value = String(position.coords.longitude);
            nearMeButton.closest('form').submit();
        });
    });
}

if (chatMessages) {
    const chatStatus = document.querySelector('[data-chat-status]');
    const messageTemplate = document.querySelector('[data-chat-message-template]');
    const currentUserId = Number(chatMessages.dataset.currentUserId);
    let lastMessageId = Number(chatMessages.dataset.lastMessageId);
    let isFetchingMessages = false;
    let connectionErrorIsVisible = false;
    const typingUrl = chatMessages.dataset.typingUrl;
    const typingStatusUrl = chatMessages.dataset.typingStatusUrl;
    const bodyInput = document.querySelector('#body');
    const replyInput = document.querySelector('input[name="reply_to_message_id"]');
    const editDialog = document.querySelector('#edit-message-dialog');
    const editForm = document.querySelector('[data-edit-form]');
    const editTextarea = editForm?.querySelector('textarea[name="body"]');
    let typingTimer;
    const orderNumber = chatMessages.dataset.orderNumber;

    const appendMessage = (message) => {
        const messageId = Number(message.id);
        if (messageId <= lastMessageId) {
            return;
        }

        const fragment = messageTemplate.content.cloneNode(true);
        const row = fragment.querySelector('[data-chat-message-row]');
        const bubble = fragment.querySelector('[data-chat-message-bubble]');
        const metadata = fragment.querySelector('[data-chat-message-meta]');
        const body = fragment.querySelector('[data-chat-message-body]');
        const isOwnMessage = Number(message.sender_id) === currentUserId;

        row.classList.add(isOwnMessage ? 'justify-end' : 'justify-start');
        bubble.classList.add(...(
            isOwnMessage
                ? ['bg-[#263b2c]', 'text-white']
                : ['border', 'border-[#eeeae1]', 'bg-white', 'text-[#26332b]']
        ));
        metadata.classList.add(...(isOwnMessage ? ['text-white/70'] : ['text-[#849085]']));
        metadata.textContent = `${message.sender_name} · ${message.created_at}`;
        body.textContent = message.deleted_at ? 'Pesan telah dihapus.' : (message.body ?? '');
        if (message.reply_to) {
            const reply = document.createElement('p');
            reply.className = 'mb-2 truncate rounded-lg bg-black/5 px-3 py-2 text-xs';
            reply.textContent = `${message.reply_to.sender_name}: ${message.reply_to.body ?? ''}`;
            body.before(reply);
        }
        if (message.attachment_url) {
            const image = document.createElement('img');
            image.src = message.attachment_url;
            image.alt = message.attachment_name ?? '';
            image.className = 'mb-2 max-h-72 rounded-xl object-cover';
            body.before(image);
        }
        if (message.read && isOwnMessage) {
            metadata.textContent += ' · Dibaca';
        }

        chatMessages.querySelector('[data-chat-empty]')?.remove();
        chatMessages.append(fragment);
        lastMessageId = messageId;
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    window.Echo?.private(`order.${orderNumber}`).listen('.chat.message.sent', (event) => {
        appendMessage(event.message);
    });

    const sendTyping = async (typing) => {
        if (!typingUrl) return;
        await fetch(typingUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({ typing }),
            credentials: 'same-origin',
        }).catch(() => {});
    };

    bodyInput?.addEventListener('input', () => {
        sendTyping(true);
        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => sendTyping(false), 2500);
    });

    document.querySelectorAll('[data-reply-message]').forEach((button) => {
        button.addEventListener('click', () => {
            replyInput.value = button.dataset.replyMessage;
            bodyInput?.focus();
        });
    });

    document.querySelectorAll('[data-edit-message]').forEach((button) => {
        button.addEventListener('click', () => {
            editForm.action = chatMessages.dataset.editUrl.replace('__MESSAGE__', button.dataset.editMessage);
            editTextarea.value = button.dataset.editBody;
            editDialog.showModal();
        });
    });
    document.querySelector('[data-edit-close]')?.addEventListener('click', () => editDialog.close());

    setInterval(async () => {
        if (!typingStatusUrl) return;
        const response = await fetch(typingStatusUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).catch(() => null);
        if (!response?.ok) return;
        const status = await response.json();
        chatStatus.textContent = status.typing ? `${status.name} sedang mengetik...` : chatMessages.dataset.statusRestored;
    }, 3000);

    const loadNewMessages = async () => {
        if (isFetchingMessages || document.hidden) {
            return;
        }

        isFetchingMessages = true;

        try {
            const messagesUrl = new URL(chatMessages.dataset.messagesUrl, window.location.origin);
            messagesUrl.searchParams.set('after', String(lastMessageId));

            const response = await fetch(messagesUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Chat update failed with status ${response.status}.`);
            }

            const { messages } = await response.json();

            for (const message of messages) {
                appendMessage(message);
            }

            if (messages.length > 0) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }

            if (connectionErrorIsVisible) {
                chatStatus.textContent = chatMessages.dataset.statusRestored;
                connectionErrorIsVisible = false;
            }
        } catch (error) {
            if (!connectionErrorIsVisible) {
                console.error('Gagal mengambil pesan chat terbaru.', error);
                chatStatus.textContent = chatMessages.dataset.statusRetry;
                connectionErrorIsVisible = true;
            }
        } finally {
            isFetchingMessages = false;
        }
    };

    chatMessages.scrollTop = chatMessages.scrollHeight;
    loadNewMessages();
    window.setInterval(loadNewMessages, 3000);
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

// ── Seller new order sound alert ──────────────────────────────────────────────
// Runs only on seller pages that have data-seller-order-alert attribute.
const sellerOrderAlert = document.querySelector('[data-seller-order-alert]');
if (sellerOrderAlert) {
    const newOrderCountUrl = sellerOrderAlert.dataset.newOrderCountUrl;
    let lastKnownId = Number(sellerOrderAlert.dataset.latestOrderId ?? 0);

    const playAlertSound = () => {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = ctx.createOscillator();
            const gainNode = ctx.createGain();
            oscillator.connect(gainNode);
            gainNode.connect(ctx.destination);
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(880, ctx.currentTime);
            oscillator.frequency.setValueAtTime(660, ctx.currentTime + 0.15);
            gainNode.gain.setValueAtTime(0.4, ctx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
            oscillator.start(ctx.currentTime);
            oscillator.stop(ctx.currentTime + 0.4);
        } catch (_e) {
            // Audio context not available.
        }
    };

    setInterval(async () => {
        if (document.hidden) return;
        const url = new URL(newOrderCountUrl, window.location.origin);
        url.searchParams.set('since_id', String(lastKnownId));
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        }).catch(() => null);
        if (!response?.ok) return;
        const data = await response.json();
        if (data.count > 0) {
            playAlertSound();
        }
        if (data.latest_id > lastKnownId) {
            lastKnownId = data.latest_id;
        }
    }, 20000);
}

import './echo';
