import './echo';
import { clearBadgeForConversation, initInboxNotifications, setActiveConversation } from './notifications';

initInboxNotifications();

const messagesEl = document.getElementById('messages');
const composerEl = document.getElementById('composer');
const attachmentInput = document.getElementById('attachment-input');
const attachmentPreview = document.getElementById('attachment-preview');

const readersByUser = new Map();

if (messagesEl && composerEl) {
    const conversationId = messagesEl.dataset.conversationId;
    const conversationType = messagesEl.dataset.conversationType;
    const readUrl = messagesEl.dataset.readUrl;
    const currentUserId = Number(messagesEl.dataset.currentUserId);

    setActiveConversation(conversationId);

    bootstrapReadersFromJson();
    rerenderReaders(conversationType);
    scrollToLatest();
    subscribeToConversation(conversationId, currentUserId, conversationType);
    wireComposer(composerEl, currentUserId);
    wireAttachmentInput();
    wireReadTracking(readUrl);
}

function bootstrapReadersFromJson() {
    const node = document.getElementById('initial-reads');
    if (!node) return;
    let initial = [];
    try {
        initial = JSON.parse(node.textContent || '[]');
    } catch (error) {
        console.warn('Could not parse initial-reads payload:', error);
        return;
    }
    initial.forEach((entry) => {
        readersByUser.set(Number(entry.user_id), {
            name: entry.user_name,
            messageId: Number(entry.message_id),
            time: formatTime(entry.read_at),
        });
    });
}

function subscribeToConversation(conversationId, currentUserId, conversationType) {
    if (!window.Echo) {
        console.warn('Echo is not initialized; live updates disabled.');
        return;
    }

    const channel = window.Echo.private(`conversations.${conversationId}`);

    channel.listen('.MessageSent', (payload) => {
        if (Number(payload.user.id) === currentUserId) {
            return;
        }
        appendMessage(payload, false);
        if (document.visibilityState === 'visible') {
            sendReadReceipt(messagesEl.dataset.readUrl, payload.id);
        }
    });

    channel.listen('.MessageRead', (payload) => {
        applyReadReceipt(payload, currentUserId, conversationType);
    });
}

function wireComposer(form, currentUserId) {
    const textarea = form.querySelector('textarea[name="body"]');

    textarea.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = textarea.value.trim();
        const file = attachmentInput?.files?.[0] ?? null;
        if (!body && !file) {
            return;
        }

        const formData = new FormData();
        if (body) formData.append('body', body);
        if (file) formData.append('attachment', file);

        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn?.setAttribute('disabled', 'disabled');

        try {
            const response = await fetch(form.dataset.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: formData,
            });

            if (!response.ok) {
                const message = await extractErrorMessage(response);
                throw new Error(message);
            }

            const payload = await response.json();
            appendMessage(payload, true);
            textarea.value = '';
            clearAttachmentPreview();
        } catch (error) {
            console.error('Failed to send message:', error);
            alert(`Could not send message: ${error.message}`);
        } finally {
            submitBtn?.removeAttribute('disabled');
        }
    });
}

function wireAttachmentInput() {
    if (!attachmentInput || !attachmentPreview) return;

    attachmentInput.addEventListener('change', () => {
        const file = attachmentInput.files?.[0];
        if (!file) {
            clearAttachmentPreview();
            return;
        }
        attachmentPreview.classList.remove('hidden');
        attachmentPreview.innerHTML = '';
        const label = document.createElement('span');
        label.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.textContent = 'Remove';
        remove.className = 'ml-3 text-xs underline';
        remove.addEventListener('click', clearAttachmentPreview);
        attachmentPreview.append(label, remove);
    });
}

function clearAttachmentPreview() {
    if (!attachmentInput || !attachmentPreview) return;
    attachmentInput.value = '';
    attachmentPreview.classList.add('hidden');
    attachmentPreview.innerHTML = '';
}

function wireReadTracking(readUrl) {
    if (!readUrl) return;
    const latestId = latestMessageId();
    if (latestId) {
        sendReadReceipt(readUrl, latestId);
    }
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            const id = latestMessageId();
            if (id) sendReadReceipt(readUrl, id);
        }
    });
}

function latestMessageId() {
    const articles = messagesEl.querySelectorAll('article[data-message-id]');
    const last = articles[articles.length - 1];
    return last ? Number(last.dataset.messageId) : null;
}

async function sendReadReceipt(url, upToId) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({ up_to_id: upToId }),
        });
        if (response.ok && messagesEl?.dataset.conversationId) {
            clearBadgeForConversation(messagesEl.dataset.conversationId);
        }
    } catch (error) {
        console.warn('Failed to send read receipt:', error);
    }
}

function applyReadReceipt(payload, currentUserId, conversationType) {
    const readerId = Number(payload.user.id);
    if (readerId === currentUserId) return;

    const ids = (payload.message_ids || []).map(Number).sort((a, b) => a - b);
    const latestForReader = ids[ids.length - 1];
    if (!latestForReader) return;

    const prev = readersByUser.get(readerId);
    if (prev && prev.messageId >= latestForReader) {
        return;
    }
    readersByUser.set(readerId, {
        name: payload.user.name,
        messageId: latestForReader,
        time: formatTime(payload.read_at),
    });

    rerenderReaders(conversationType);
}

function rerenderReaders(conversationType) {
    document.querySelectorAll('[data-readers-for]').forEach((el) => {
        el.textContent = '';
    });

    const grouped = new Map();
    for (const [, info] of readersByUser) {
        if (!grouped.has(info.messageId)) grouped.set(info.messageId, []);
        grouped.get(info.messageId).push(info);
    }

    grouped.forEach((readers, messageId) => {
        const slot = document.querySelector(`[data-readers-for="${messageId}"]`);
        if (!slot) return;
        if (conversationType === 'dm') {
            slot.textContent = `Seen at ${readers[0].time}`;
        } else {
            const list = readers.map((r) => `${r.name} ${r.time}`).join(', ');
            slot.textContent = `Seen by ${list}`;
        }
    });
}

function appendMessage(payload, mine) {
    const article = document.createElement('article');
    article.dataset.messageId = String(payload.id);
    article.className = `flex flex-col ${mine ? 'items-end' : 'items-start'}`;

    const bubble = document.createElement('div');
    bubble.className = `max-w-[70%] rounded-lg px-3 py-2 ${
        mine
            ? 'bg-[#1b1b18] text-white dark:bg-white dark:text-black'
            : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100'
    }`;

    const author = document.createElement('p');
    author.className = 'text-xs opacity-70';
    author.textContent = payload.user?.name ?? 'Unknown';
    bubble.append(author);

    if (payload.body) {
        const body = document.createElement('p');
        body.className = 'whitespace-pre-wrap break-words text-sm';
        body.textContent = payload.body;
        bubble.append(body);
    }

    if (payload.attachment) {
        const wrap = document.createElement('div');
        wrap.className = 'mt-2';
        wrap.append(renderAttachment(payload.attachment));
        bubble.append(wrap);
    }

    const time = document.createElement('time');
    time.className = 'mt-1 text-[10px] text-gray-400';
    time.textContent = formatTimestamp(payload.created_at);

    article.append(bubble, time);

    if (mine) {
        const readers = document.createElement('div');
        readers.className = 'readers mt-0.5 text-[10px] text-gray-500';
        readers.dataset.readersFor = String(payload.id);
        article.append(readers);
    }

    messagesEl.append(article);
    scrollToLatest();
}

function renderAttachment(attachment) {
    const mime = attachment.mime || '';
    if (mime.startsWith('image/')) {
        const link = document.createElement('a');
        link.href = attachment.url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.className = 'block';
        const img = document.createElement('img');
        img.src = attachment.url;
        img.alt = attachment.name || '';
        img.loading = 'lazy';
        img.className = 'max-h-64 max-w-full rounded-md object-cover';
        link.append(img);
        return link;
    }
    if (mime.startsWith('video/')) {
        const video = document.createElement('video');
        video.controls = true;
        video.preload = 'metadata';
        video.className = 'max-h-64 max-w-full rounded-md';
        const src = document.createElement('source');
        src.src = attachment.url;
        src.type = mime;
        video.append(src);
        return video;
    }
    const link = document.createElement('a');
    link.href = attachment.url;
    link.target = '_blank';
    link.rel = 'noopener';
    link.className = 'inline-flex items-center gap-2 rounded-md border border-current/20 px-2 py-1 text-xs underline';
    link.textContent = `${attachment.name ?? 'file'}${attachment.size ? ` (${(attachment.size / 1024).toFixed(1)} KB)` : ''}`;
    return link;
}

function scrollToLatest() {
    if (!messagesEl) return;
    messagesEl.scrollTop = messagesEl.scrollHeight;
}

function formatTimestamp(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    return date.toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatTime(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    return date.toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function extractErrorMessage(response) {
    const fallback = `HTTP ${response.status}`;
    if (response.status === 413) {
        return 'File is too large (limit 20 MB).';
    }
    try {
        const data = await response.clone().json();
        if (data?.errors) {
            return Object.values(data.errors).flat().join(' ');
        }
        if (data?.message) {
            return data.message;
        }
    } catch (_) {
        const text = await response.text().catch(() => '');
        if (text && text.length < 300) return text;
    }
    return fallback;
}
