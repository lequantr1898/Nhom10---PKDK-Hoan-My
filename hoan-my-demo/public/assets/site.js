'use strict';

const reminderPanel = document.querySelector('[data-reminder-live]');
if (reminderPanel) {
    const reminderUrl = new URL(window.location.href);
    reminderUrl.searchParams.set('poll', '1');
    let checkingReminder = false;

    async function refreshReminder() {
        if (document.hidden || checkingReminder) return;
        checkingReminder = true;
        try {
            const response = await fetch(reminderUrl, { cache: 'no-store' });
            if (!response.ok) return;
            const documentUpdate = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextPanel = documentUpdate.querySelector('[data-reminder-live]');
            if (nextPanel && nextPanel.innerHTML !== reminderPanel.innerHTML && !reminderPanel.contains(document.activeElement)) {
                reminderPanel.replaceChildren(...nextPanel.childNodes);
            }
        } catch {
            // A later refresh can recover a temporarily unavailable inbox.
        } finally {
            checkingReminder = false;
        }
    }

    window.setInterval(refreshReminder, 5000);
    document.addEventListener('visibilitychange', refreshReminder);
}

const menu = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#main-nav');

function setMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
    navigation.classList.toggle('is-open', open);
}

const appointmentForm = document.querySelector('[data-availability]');
if (appointmentForm) {
    const department = appointmentForm.elements.department;
    const date = appointmentForm.elements.date;
    const fieldset = appointmentForm.querySelector('.slot-field');
    const status = fieldset.querySelector('.slot-status');
    const grid = fieldset.querySelector('.slot-grid');
    const options = [...grid.querySelectorAll('.slot-option')];
    const submit = appointmentForm.querySelector('button[type="submit"]');
    let request;

    function renderSlots(slots = {}) {
        let selectionLost = false;
        for (const option of options) {
            const radio = option.querySelector('input');
            const state = option.querySelector('.slot-state');
            const availability = slots[radio.value];
            radio.disabled = availability === 'booked' || availability === 'past';
            if (radio.disabled && radio.checked) {
                radio.checked = false;
                selectionLost = true;
            }
            state.hidden = !radio.disabled;
            state.textContent = availability === 'booked' ? 'Đã kín' : availability === 'past' ? 'Đã qua' : '';
        }
        return selectionLost;
    }

    async function checkAvailability() {
        request?.abort();
        const departmentValue = department?.value ?? appointmentForm.dataset.department;
        grid.hidden = true;
        fieldset.disabled = true;
        if (!departmentValue || !date.value || !date.validity.valid) {
            submit.disabled = false;
            status.textContent = department ? 'Chọn chuyên khoa và ngày khám để xem giờ trống.' : 'Chọn ngày khám để xem giờ trống.';
            return;
        }

        const controller = new AbortController();
        request = controller;
        submit.disabled = true;
        status.textContent = 'Đang kiểm tra giờ trống…';
        const params = new URLSearchParams({ page: 'availability', department: departmentValue, date: date.value });
        const code = appointmentForm.elements.code;
        if (code) params.set('code', code.value);

        try {
            const response = await fetch(`index.php?${params}`, { signal: controller.signal });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const { slots } = await response.json();
            if (controller.signal.aborted) return;
            const selectionLost = renderSlots(slots);
            const hasAvailability = Object.values(slots).includes('available');
            if (!hasAvailability) {
                status.textContent = 'Ngày này không còn giờ trống. Vui lòng chọn ngày khác.';
            } else if (selectionLost) {
                status.textContent = 'Giờ đã chọn không còn trống. Vui lòng chọn giờ khác.';
            } else {
                status.textContent = 'Chọn một giờ khám còn trống.';
            }
            submit.disabled = !hasAvailability;
        } catch {
            if (controller.signal.aborted) return;
            renderSlots();
            status.textContent = 'Chưa tải được giờ trống. Hệ thống sẽ kiểm tra khi bạn gửi lịch.';
            submit.disabled = false;
        }
        grid.hidden = false;
        fieldset.disabled = false;
    }

    function changeSchedule() {
        const selected = grid.querySelector('input:checked');
        if (selected) selected.checked = false;
        checkAvailability();
    }

    department?.addEventListener('change', changeSchedule);
    date.addEventListener('change', changeSchedule);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) checkAvailability();
    });
    checkAvailability();
}

if (menu && navigation) {
    menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') === 'false'));
    navigation.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
    document.querySelector('.masthead').addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            setMenu(false);
            menu.focus();
        }
    });
}

const carousel = document.querySelector('[data-carousel]');
if (carousel) {
    const slides = Array.from(carousel.querySelectorAll('.carousel-item'));
    const indicators = Array.from(carousel.querySelectorAll('[data-slide]'));
    const controls = carousel.querySelector('.hero-controls');
    let active = 0;

    function showSlide(index) {
        const next = (index + slides.length) % slides.length;
        if (next === active) return;

        slides[active].hidden = true;
        slides[active].classList.remove('is-entering');
        indicators[active].classList.remove('active');
        indicators[active].removeAttribute('aria-current');

        active = next;
        slides[active].hidden = false;
        slides[active].classList.add('is-entering');
        indicators[active].classList.add('active');
        indicators[active].setAttribute('aria-current', 'true');
    }

    controls.hidden = false;
    controls.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        showSlide(button.hasAttribute('data-step') ? active + Number(button.dataset.step) : Number(button.dataset.slide));
    });
    controls.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            showSlide(active + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    });
}

const chatLauncher = document.querySelector('[data-chat-launcher]');
if (chatLauncher) {
    const toggle = chatLauncher.querySelector('button.chat-toggle');
    const popup = chatLauncher.querySelector('.chat-popup');
    const close = popup.querySelector('.chat-popup-close');
    const frame = popup.querySelector('iframe');

    function setChatOpen(open) {
        popup.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            if (frame.hasAttribute('src')) {
                frame.contentDocument?.dispatchEvent(new Event('chat:open'));
            } else {
                frame.src = frame.dataset.src;
            }
            close.focus();
        } else {
            toggle.focus();
        }
    }

    function closeChatOnEscape(event) {
        if (event.key === 'Escape' && !popup.hidden) {
            event.preventDefault();
            setChatOpen(false);
        }
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => setChatOpen(popup.hidden));
    close.addEventListener('click', () => setChatOpen(false));
    chatLauncher.addEventListener('keydown', closeChatOnEscape);
    frame.addEventListener('load', () => frame.contentDocument?.addEventListener('keydown', closeChatOnEscape));
}

const chatNotificationsUrl = new URL('index.php?page=support-notifications', window.location.href);
const unreadDot = document.querySelector('[data-chat-unread]');
if (unreadDot) {
    let unreadRequest;
    async function refreshUnread() {
        if (document.hidden) return;
        unreadRequest?.abort();
        const request = new AbortController();
        unreadRequest = request;
        try {
            const response = await fetch(chatNotificationsUrl, { signal: request.signal, cache: 'no-store' });
            if (response.status === 401) unreadDot.hidden = true;
            if (!response.ok) return;
            const { unread } = await response.json();
            if (!request.signal.aborted) unreadDot.hidden = !unread;
        } catch {
            // The next check can recover a temporarily unavailable notification.
        }
    }

    refreshUnread();
    document.addEventListener('chat:read', refreshUnread);
    document.addEventListener('visibilitychange', refreshUnread);
    window.setInterval(refreshUnread, 5000);
}

const chatBlocks = [...document.querySelectorAll('[data-chat-refresh]')];
if (chatBlocks.length) {
    const url = new URL(window.location.href);
    const log = document.querySelector('.chat-log');
    const composer = document.querySelector('[data-chat-compose]');
    url.searchParams.set('poll', '1');
    if (log) log.scrollTop = log.scrollHeight;

    let pollRequest;
    let sending = false;
    let readThrough = '';
    let markingRead = false;

    function chatIsVisible() {
        return !document.hidden && !window.frameElement?.closest('[hidden]');
    }

    async function markLatestMessageRead() {
        const latest = log?.dataset.chatLastMessage;
        if (!latest || latest === readThrough || markingRead || !chatIsVisible()) return;

        const message = log.lastElementChild.getBoundingClientRect();
        const viewport = log.getBoundingClientRect();
        if (message.bottom <= Math.max(viewport.top, 0) || message.bottom > Math.min(viewport.bottom, window.innerHeight) + 1) return;

        const csrf = document.querySelector('.chat-form [name="csrf"]').value;
        const endpoint = new URL(chatNotificationsUrl);
        const chatId = url.searchParams.get('chat');
        if (chatId) endpoint.searchParams.set('chat', chatId);
        markingRead = true;
        try {
            const body = new URLSearchParams({ csrf, message_id: latest });
            const response = await fetch(endpoint, { method: 'POST', body, keepalive: true });
            if (response.ok) {
                readThrough = latest;
                const notificationDocument = window.frameElement ? window.parent.document : document;
                notificationDocument.dispatchEvent(new Event('chat:read'));
                if (chatId) refreshChat();
            }
        } catch {
            // Reading can be recorded on the next chat refresh.
        } finally {
            markingRead = false;
        }
    }

    function updateChatLog(fresh, followLatest) {
        const position = log.scrollTop;
        const follow = followLatest || log.scrollHeight - position - log.clientHeight < 32;
        const messages = [...fresh.children];
        const current = [...log.children];
        if (current.length <= messages.length && current.every((message, index) => message.isEqualNode(messages[index]))) {
            log.append(...messages.slice(current.length));
        } else {
            log.replaceChildren(...fresh.childNodes);
        }
        log.scrollTop = follow ? log.scrollHeight : position;
    }

    function updateChat(next, followLatest = false) {
        for (const block of chatBlocks) {
            const fresh = next.querySelector(`[data-chat-refresh="${block.dataset.chatRefresh}"]`);
            if (block === log && fresh) log.dataset.chatLastMessage = fresh.dataset.chatLastMessage;
            if (!fresh || fresh.innerHTML === block.innerHTML) continue;
            if (block === log) {
                updateChatLog(fresh, followLatest);
            } else if (!block.contains(document.activeElement)) {
                block.replaceChildren(...fresh.childNodes);
            }
        }
        const updatedBotAction = next.querySelector('[data-chat-bot-action]');
        if (composer && updatedBotAction) {
            for (const form of composer.querySelectorAll('[data-chat-bot-action]')) {
                form.hidden = updatedBotAction.hidden;
            }
        }
        markLatestMessageRead();
    }

    async function refreshChat() {
        if (pollRequest || sending || !chatIsVisible()) return;
        const request = new AbortController();
        pollRequest = request;
        try {
            const response = await fetch(url, { cache: 'no-store', signal: request.signal });
            if (!response.ok) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!request.signal.aborted) updateChat(next);
        } catch {
            // A later refresh can recover a temporarily unavailable conversation.
        } finally {
            pollRequest = null;
        }
    }

    if (composer) {
        const messageForm = composer.querySelector('.chat-form');
        const field = messageForm.elements.message;
        const error = composer.querySelector('[data-chat-send-error]');
        const sendError = 'Chưa gửi được yêu cầu. Vui lòng thử lại.';

        composer.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (sending) return;

            const form = event.target;
            const submitter = event.submitter;
            const data = new URLSearchParams(new FormData(form));
            if (submitter?.name) data.append(submitter.name, submitter.value);

            sending = true;
            pollRequest?.abort();
            error.hidden = true;
            try {
                const response = await fetch(form.action, { method: 'POST', body: data });
                const next = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (!response.ok || !response.redirected || !next.querySelector('.chat-log')) {
                    throw new Error(next.querySelector('.feedback.error')?.textContent.trim() || sendError);
                }

                const focusComposer = submitter && document.activeElement === submitter && (form === messageForm || form.matches('.chat-handoff'));
                updateChat(next, true);
                if (form === messageForm && field.value === data.get('message')) field.value = '';
                if (focusComposer) field.focus({ preventScroll: true });
            } catch (failure) {
                error.textContent = failure instanceof TypeError ? sendError : failure.message;
                error.hidden = false;
            } finally {
                sending = false;
            }
        });
    }

    document.addEventListener('chat:open', refreshChat);
    if (log) {
        document.addEventListener('scroll', markLatestMessageRead, { capture: true, passive: true });
        document.addEventListener('visibilitychange', markLatestMessageRead);
        window.addEventListener('resize', markLatestMessageRead);
        markLatestMessageRead();
    }
    window.setInterval(refreshChat, 5000);
}
