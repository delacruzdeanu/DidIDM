let activeConversationId = null;
let unreadCounts = new Map();
let appName = '';
let defaultTitle = '';
let initialized = false;

function formatBadge(count) {
    if (count <= 0) return '';
    return count > 99 ? '99+' : String(count);
}

function setBadge(conversationId, count) {
    const id = Number(conversationId);
    if (count > 0) {
        unreadCounts.set(id, count);
    } else {
        unreadCounts.delete(id);
    }

    const link = document.querySelector(`[data-conversation-id="${id}"]`);
    if (!link) return;

    const badge = link.querySelector('[data-unread-badge]');
    if (!badge) return;

    const isActive = activeConversationId === id;
    if (count > 0 && !isActive) {
        badge.textContent = formatBadge(count);
        badge.classList.remove('hidden');
        badge.classList.add('inline-flex');
        link.classList.add('font-semibold');
    } else {
        badge.classList.add('hidden');
        badge.classList.remove('inline-flex');
        link.classList.remove('font-semibold');
    }

    updateDocumentTitle();
}

function updateDocumentTitle() {
    let total = 0;
    for (const [id, count] of unreadCounts) {
        if (id !== activeConversationId) {
            total += count;
        }
    }

    document.title = total > 0 ? `(${total}) ${appName}` : defaultTitle;
}

function shouldShowBrowserNotification(conversationId) {
    if (typeof Notification === 'undefined' || Notification.permission !== 'granted') {
        return false;
    }
    if (document.visibilityState === 'hidden') {
        return true;
    }
    return activeConversationId !== Number(conversationId);
}

function showBrowserNotification(payload) {
    if (!shouldShowBrowserNotification(payload.conversation_id)) {
        return;
    }

    const senderName = payload.sender?.name ?? 'Someone';
    const body = payload.preview
        ? `${senderName}: ${payload.preview}`
        : `${senderName} sent a message`;

    const notification = new Notification(payload.conversation_label || senderName, {
        body,
        tag: `conversation-${payload.conversation_id}`,
    });

    notification.onclick = () => {
        window.focus();
        const link = document.querySelector(
            `[data-conversation-id="${payload.conversation_id}"]`,
        );
        if (link?.href) {
            window.location.href = link.href;
        }
        notification.close();
    };
}

function wireEnableNotificationsButton() {
    const button = document.getElementById('enable-notifications');
    if (!button || typeof Notification === 'undefined') {
        return;
    }

    if (Notification.permission === 'default') {
        button.classList.remove('hidden');
    }

    button.addEventListener('click', async () => {
        const result = await Notification.requestPermission();
        if (result === 'granted' || result === 'denied') {
            button.classList.add('hidden');
        }
    });
}

function bootstrapBadges() {
    for (const [id, count] of unreadCounts) {
        setBadge(id, count);
    }
    if (activeConversationId) {
        setBadge(activeConversationId, 0);
    }
    updateDocumentTitle();
}

function subscribeToInbox(userId) {
    if (!window.Echo || !userId) {
        console.warn('Echo is not initialized; inbox updates disabled.');
        return;
    }

    window.Echo.private(`App.Models.User.${userId}`).listen('.InboxUpdated', (payload) => {
        setBadge(payload.conversation_id, Number(payload.unread_count));
        showBrowserNotification(payload);
    });
}

export function setActiveConversation(conversationId) {
    activeConversationId = conversationId ? Number(conversationId) : null;
    if (activeConversationId) {
        setBadge(activeConversationId, 0);
    }
    updateDocumentTitle();
}

export function clearBadgeForConversation(conversationId) {
    setBadge(conversationId, 0);
}

export function initInboxNotifications() {
    if (initialized) return;

    const inboxStateNode = document.getElementById('inbox-state');
    if (!inboxStateNode) return;

    initialized = true;

    let inboxState = {};
    try {
        inboxState = JSON.parse(inboxStateNode.textContent || '{}');
    } catch (error) {
        console.warn('Could not parse inbox-state:', error);
        return;
    }

    const userId = Number(inboxState.userId);
    appName = inboxState.appName || document.title;
    defaultTitle = document.title;
    activeConversationId = inboxState.activeConversationId
        ? Number(inboxState.activeConversationId)
        : null;
    unreadCounts = new Map(
        Object.entries(inboxState.unreadCounts || {}).map(([id, count]) => [
            Number(id),
            Number(count),
        ]),
    );

    wireEnableNotificationsButton();
    bootstrapBadges();
    subscribeToInbox(userId);
}
