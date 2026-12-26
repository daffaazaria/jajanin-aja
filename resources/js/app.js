const chatMessages = document.querySelector('[data-chat-messages]');

if (chatMessages) {
    const chatStatus = document.querySelector('[data-chat-status]');
    const messageTemplate = document.querySelector('[data-chat-message-template]');
    const currentUserId = Number(chatMessages.dataset.currentUserId);
    let lastMessageId = Number(chatMessages.dataset.lastMessageId);
    let isFetchingMessages = false;
    let connectionErrorIsVisible = false;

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
                metadata.classList.add(...(
                    isOwnMessage ? ['text-white/70'] : ['text-[#849085]']
                ));
                metadata.textContent = `${message.sender_name} · ${message.created_at}`;
                body.textContent = message.body;

                chatMessages.querySelector('[data-chat-empty]')?.remove();
                chatMessages.append(fragment);
                lastMessageId = Number(message.id);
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
