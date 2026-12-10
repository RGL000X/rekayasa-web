import { Modal, Toast } from 'bootstrap';

const POLL_INTERVAL_MS = 5000;
const MAX_ANNOUNCED_NOTIFICATION_IDS = 100;

let knownNotificationIds = new Set();
let announcedNotificationIds = new Set();
let refreshInProgress = false;

function notificationRoot() {
    return document.querySelector('[data-notification-root]');
}

function announcedNotificationStorageKey() {
    return notificationRoot()?.dataset.notificationStorageKey;
}

function loadAnnouncedNotificationIds() {
    const key = announcedNotificationStorageKey();

    if (!key) return new Set();

    try {
        const stored = sessionStorage.getItem(key);
        const ids = stored ? JSON.parse(stored) : [];

        return new Set(Array.isArray(ids) ? ids.filter((id) => typeof id === 'string') : []);
    } catch (error) {
        console.warn('Status popup notifikasi tidak dapat dibaca.', error);
        return new Set();
    }
}

function saveAnnouncedNotificationIds() {
    const key = announcedNotificationStorageKey();

    if (!key) return;

    try {
        const recentIds = [...announcedNotificationIds].slice(-MAX_ANNOUNCED_NOTIFICATION_IDS);
        sessionStorage.setItem(key, JSON.stringify(recentIds));
        announcedNotificationIds = new Set(recentIds);
    } catch (error) {
        console.warn('Status popup notifikasi tidak dapat disimpan.', error);
    }
}

function notificationId(notification) {
    return String(notification?.id ?? '');
}

function notificationTitle(notification) {
    return typeof notification?.title === 'string' && notification.title ? notification.title : 'Notifikasi';
}

function notificationMessage(notification) {
    return typeof notification?.message === 'string' ? notification.message : '';
}

function safeIconClass(icon) {
    return typeof icon === 'string' && /^bi-[a-z0-9-]+$/.test(icon) ? icon : 'bi-bell-fill';
}

function renderEmpty(message) {
    const list = document.querySelector('[data-notification-list]');

    if (!list) return;

    const empty = document.createElement('div');
    empty.className = 'kost-notification-empty';

    const icon = document.createElement('span');
    icon.className = 'kost-notification-empty-icon';
    icon.setAttribute('aria-hidden', 'true');
    const iconGlyph = document.createElement('i');
    iconGlyph.className = 'bi bi-bell-slash';
    icon.appendChild(iconGlyph);

    const title = document.createElement('span');
    title.className = 'fw-semibold';
    title.textContent = message;

    const description = document.createElement('span');
    description.className = 'small text-muted';
    description.textContent = 'Notifikasi baru akan muncul di sini.';

    empty.append(icon, title, description);
    list.replaceChildren(empty);
}

function renderNotifications(notifications) {
    const list = document.querySelector('[data-notification-list]');

    if (!list) return;

    if (notifications.length === 0) {
        renderEmpty('Belum ada notifikasi.');
        return;
    }

    list.replaceChildren();

    notifications.forEach((notification) => {
        const id = notificationId(notification);
        const title = notificationTitle(notification);
        const message = notificationMessage(notification);
        const isUnread = Boolean(notification.is_unread);

        const button = document.createElement('button');
        button.type = 'button';
        button.className = `list-group-item list-group-item-action p-3 w-100 text-start border-0 border-bottom rounded-0 ${isUnread ? 'list-group-item-primary' : ''}`.trim();
        button.setAttribute('data-notification-open', '');
        button.dataset.notificationId = id;
        button.dataset.notificationUrl = typeof notification.open_url === 'string' ? notification.open_url : '';
        button.setAttribute('aria-label', `Buka notifikasi: ${title}`);

        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex gap-3 align-items-start';

        const iconWrapper = document.createElement('span');
        iconWrapper.className = `rounded-circle p-2 flex-shrink-0 ${isUnread ? 'bg-primary-subtle text-primary' : 'bg-body-tertiary text-muted'}`;
        iconWrapper.setAttribute('aria-hidden', 'true');

        const icon = document.createElement('i');
        icon.className = `bi ${safeIconClass(notification.icon)}`;
        iconWrapper.appendChild(icon);

        const content = document.createElement('span');
        content.className = 'flex-grow-1 min-w-0';

        const titleRow = document.createElement('span');
        titleRow.className = 'd-flex justify-content-between gap-2 flex-wrap align-items-center';

        const titleElement = document.createElement('span');
        titleElement.className = 'fw-semibold';
        titleElement.textContent = title;
        titleRow.appendChild(titleElement);

        if (isUnread) {
            const badge = document.createElement('span');
            badge.className = 'badge text-bg-primary';
            badge.textContent = 'Baru';
            titleRow.appendChild(badge);
        }

        content.appendChild(titleRow);

        if (message) {
            const messageElement = document.createElement('span');
            messageElement.className = 'd-block small mt-1';
            messageElement.textContent = message;
            content.appendChild(messageElement);
        }

        const meta = document.createElement('span');
        meta.className = 'd-block small text-muted mt-2';
        const createdAt = typeof notification.created_at === 'string' ? notification.created_at : '';
        const createdAtHuman = typeof notification.created_at_human === 'string' ? notification.created_at_human : '';
        const typeLabel = typeof notification.type_label === 'string' ? notification.type_label : '';
        meta.textContent = [createdAtHuman || createdAt, typeLabel].filter(Boolean).join(' · ');
        content.appendChild(meta);

        const chevron = document.createElement('i');
        chevron.className = 'bi bi-chevron-right text-muted flex-shrink-0';
        chevron.setAttribute('aria-hidden', 'true');

        wrapper.append(iconWrapper, content, chevron);
        button.appendChild(wrapper);
        list.appendChild(button);
    });
}

function closeNotificationMenu() {
    const modal = document.getElementById('notificationModal');

    if (modal instanceof HTMLElement) {
        Modal.getOrCreateInstance(modal).hide();
    }
}

function updateUnreadCount(unreadCount) {
    const root = notificationRoot();
    const count = Math.max(0, Number.isFinite(unreadCount) ? Number(unreadCount) : 0);
    const countElement = root?.querySelector('[data-notification-count]');
    const statusElement = document.querySelector('[data-notification-status]');
    const trigger = root?.querySelector('[data-notification-toggle]');

    if (countElement instanceof HTMLElement) {
        countElement.textContent = String(count);
        countElement.hidden = count === 0;
    }

    if (statusElement instanceof HTMLElement) {
        statusElement.textContent = `${count} belum dibaca`;
    }

    if (trigger instanceof HTMLElement) {
        trigger.setAttribute('aria-label', count > 0 ? `Notifikasi, ${count} belum dibaca` : 'Notifikasi');
    }
}

function showNotificationToast(notification) {
    const root = notificationRoot();
    const toastContainer = root?.querySelector('#notificationToasts') || document.getElementById('notificationToasts');

    if (!toastContainer) return;

    const title = notificationTitle(notification);
    const message = notificationMessage(notification);
    const typeLabel = typeof notification.type_label === 'string' ? notification.type_label : 'Notifikasi';

    const toastElement = document.createElement('div');
    toastElement.className = 'toast kost-notification-toast';
    toastElement.setAttribute('role', 'alert');
    toastElement.setAttribute('aria-live', 'assertive');
    toastElement.setAttribute('aria-atomic', 'true');

    const header = document.createElement('div');
    header.className = 'toast-header';

    const icon = document.createElement('i');
    icon.className = `bi ${safeIconClass(notification.icon)} kost-notification-toast-icon`;
    icon.setAttribute('aria-hidden', 'true');

    const heading = document.createElement('div');
    heading.className = 'kost-notification-toast-heading';

    const titleElement = document.createElement('strong');
    titleElement.className = 'kost-notification-toast-title';
    titleElement.textContent = title;

    const typeElement = document.createElement('small');
    typeElement.className = 'kost-notification-toast-type';
    typeElement.textContent = typeLabel;
    heading.append(titleElement, typeElement);

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'btn-close kost-notification-toast-close';
    closeButton.setAttribute('data-bs-dismiss', 'toast');
    closeButton.setAttribute('aria-label', 'Tutup');

    header.append(icon, heading, closeButton);

    const body = document.createElement('div');
    body.className = 'toast-body';

    const messageElement = document.createElement('div');
    messageElement.textContent = message || 'Ada notifikasi baru.';
    body.appendChild(messageElement);

    if (notification.open_url || notificationId(notification)) {
        const openButton = document.createElement('button');
        openButton.type = 'button';
        openButton.className = 'btn btn-sm btn-outline-primary mt-2 kost-notification-toast-action';
        openButton.textContent = 'Lihat';
        openButton.setAttribute('data-notification-open', '');
        openButton.dataset.notificationId = notificationId(notification);
        openButton.dataset.notificationUrl = typeof notification.open_url === 'string' ? notification.open_url : '';
        body.appendChild(openButton);
    }

    toastElement.append(header, body);
    toastContainer.appendChild(toastElement);

    const toast = new Toast(toastElement, { delay: 10000 });
    toastElement.addEventListener('hidden.bs.toast', () => toastElement.remove());
    toast.show();
}

function notificationUrl(trigger) {
    if (trigger.dataset.notificationUrl) {
        return trigger.dataset.notificationUrl;
    }

    const id = trigger.dataset.notificationId || '';
    const root = notificationRoot();
    const template = root?.dataset.openUrlTemplate || '/notifications/__NOTIFICATION_ID__/open';

    return template.replace('__NOTIFICATION_ID__', encodeURIComponent(id));
}

function submitNotificationOpen(trigger) {
    const action = notificationUrl(trigger);

    if (!action) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    form.style.display = 'none';

    const token = document.querySelector('meta[name="csrf-token"]');
    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = token instanceof HTMLMetaElement ? token.content : '';
    form.appendChild(tokenInput);

    document.body.appendChild(form);
    form.submit();
}

async function refreshNotifications() {
    const root = notificationRoot();

    if (!root || refreshInProgress) return;

    const feedUrl = root.dataset.feedUrl;

    if (!feedUrl) return;

    refreshInProgress = true;

    try {
        const response = await fetch(feedUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store',
        });

        if (!response.ok) {
            throw new Error(`Notification feed returned ${response.status}`);
        }

        const payload = await response.json();
        const notifications = Array.isArray(payload.notifications) ? payload.notifications : [];
        const unreadCount = Number(payload.unreadCount ?? 0);

        renderNotifications(notifications);
        updateUnreadCount(Number.isFinite(unreadCount) ? unreadCount : 0);

        const incomingNotifications = notifications.filter((notification) => (
            Boolean(notification.is_unread)
            && !knownNotificationIds.has(notificationId(notification))
            && !announcedNotificationIds.has(notificationId(notification))
            && notificationId(notification) !== ''
        ));

        incomingNotifications.forEach((notification) => {
            announcedNotificationIds.add(notificationId(notification));
            showNotificationToast(notification);
        });
        saveAnnouncedNotificationIds();

        knownNotificationIds = new Set(notifications.map(notificationId).filter(Boolean));
    } catch (error) {
        console.warn('Gagal memuat notifikasi.', error);
    } finally {
        refreshInProgress = false;
    }
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const closeTrigger = event.target.closest('[data-notification-close]');
    if (closeTrigger instanceof HTMLElement) {
        event.preventDefault();
        closeNotificationMenu();
        return;
    }

    const trigger = event.target.closest('[data-notification-open]');
    if (!(trigger instanceof HTMLElement)) return;

    event.preventDefault();
    submitNotificationOpen(trigger);
});

document.addEventListener('DOMContentLoaded', () => {
    if (!notificationRoot()) return;

    announcedNotificationIds = loadAnnouncedNotificationIds();
    refreshNotifications();
    window.setInterval(refreshNotifications, POLL_INTERVAL_MS);
});
