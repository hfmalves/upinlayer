import { $, $$, handle, read, write } from './dom.js';
import { profileDefaults } from '../data/membership.mjs';
import { hasShellTranslation, shellLocales, translateShell } from '../data/shell-language.mjs';

const localeKey = 'shell-locale';
const noticeKey = 'header-notifications';

export function headerLocale() {
    const saved = read(localeKey, document.documentElement.lang);
    return Object.hasOwn(shellLocales, saved) ? saved : 'en';
}

export function syncHeaderProfile(profile = read('profile', {}), locale = headerLocale()) {
    const identity = {...profileDefaults, ...profile};
    for (const field of $$('[data-header-profile]')) {
        const key = field.dataset.headerProfile;
        field.textContent = key === 'role' ? translateShell(identity.role, locale) : identity[key];
    }
    const initials = identity.name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('');
    for (const avatar of $$('[data-header-avatar]')) avatar.textContent = initials;
}

function initInbox() {
    const inbox = $('#header-notifications');
    const trigger = $('[aria-controls="header-notifications"]');
    const badge = $('[data-unread]', trigger);
    const rows = $$('[data-notice-id]', inbox);
    const filters = $$('[data-notice-filter]', inbox);
    const markAll = $('[data-notices-read]', inbox);
    const mute = $('[data-notice-mute]', inbox);
    const summary = $('[data-notice-summary]', inbox);
    const status = $('[data-notice-status]', inbox);
    const fallback = {
        readIds: rows.filter(row => !row.hasAttribute('data-notice-unread')).map(row => row.dataset.noticeId),
        muted: false
    };
    if (read('notices-read', false)) fallback.readIds.push('tasks', 'invoice');
    function loadState() {
        const saved = read(noticeKey, fallback);
        return {
            readIds: Array.isArray(saved.readIds) ? saved.readIds : fallback.readIds,
            muted: saved.muted === true
        };
    }
    let state = loadState();
    let filter = 'all';

    function render(announce = false) {
        const locale = headerLocale();
        const t = label => translateShell(label, locale);
        const checked = new Set(state.readIds);
        let unreadCount = 0;
        for (const row of rows) {
            const unread = !checked.has(row.dataset.noticeId);
            unreadCount += Number(unread);
            row.toggleAttribute('data-notice-unread', unread);
            row.hidden = filter === 'unread' && !unread;
            const button = $('[data-notice-toggle]', row);
            const action = t(unread ? 'Mark as read' : 'Mark as unread');
            button.setAttribute('aria-label', action);
            button.title = action;
            $('i', button).className = 'bi bi-' + (unread ? 'envelope-open' : 'envelope');
        }
        for (const button of filters) button.setAttribute('aria-pressed', String(button.dataset.noticeFilter === filter));

        const count = new Intl.NumberFormat(locale === 'ar' ? 'ar-EG' : locale).format(unreadCount);
        const accessibleSummary = unreadCount
            ? count + ' ' + t(unreadCount === 1 ? 'New notification' : 'New notifications')
            : t('All caught up');
        summary.textContent = accessibleSummary;
        badge.textContent = count;
        badge.hidden = !unreadCount || state.muted;
        trigger.setAttribute('aria-label', t('Notifications') + ', ' + accessibleSummary);
        markAll.disabled = unreadCount === 0;
        mute.setAttribute('aria-pressed', String(state.muted));
        mute.title = t(state.muted ? 'Unmute badge' : 'Mute badge');
        $('[data-notice-empty]', inbox).hidden = filter !== 'unread' || unreadCount > 0;
        if (announce) status.textContent = accessibleSummary;
    }

    function save(changes) {
        state = {...state, ...changes};
        write(noticeKey, state);
        render(true);
    }

    handle(inbox, 'click', '[data-notice-filter]', button => {
        filter = button.dataset.noticeFilter;
        render();
    });
    handle(inbox, 'click', '[data-notice-toggle]', button => {
        const id = button.closest('[data-notice-id]').dataset.noticeId;
        const readIds = new Set(state.readIds);
        if (readIds.has(id)) readIds.delete(id);
        else {
            readIds.add(id);
            if (filter === 'unread' && document.activeElement === button) filters[1].focus();
        }
        save({readIds: [...readIds]});
    });
    handle(inbox, 'click', '[data-notice-link]', link => {
        const id = link.closest('[data-notice-id]').dataset.noticeId;
        if (!state.readIds.includes(id)) save({readIds: [...state.readIds, id]});
    });
    markAll.addEventListener('click', () => {
        if (document.activeElement === markAll) filters.find(button => button.dataset.noticeFilter === filter).focus();
        save({readIds: rows.map(row => row.dataset.noticeId)});
    });
    mute.addEventListener('click', () => save({muted: !state.muted}));
    window.addEventListener('storage', event => {
        if (event.key === 'ah-admin:' + noticeKey) {
            state = loadState();
            render();
        }
    });
    return render;
}

export function initHeaderTools(refreshRailTitle) {
    const languages = $('#header-languages');
    const trigger = $('[aria-controls="header-languages"]');
    const flag = $('[data-active-language-flag]', trigger);
    const code = $('[data-active-language]', trigger);
    const railButtons = $$('[data-rail-group]');
    const controls = $$('[data-shell-label]');
    const regions = $$('[data-shell-region]');
    const renderInbox = initInbox();

    function renderLanguage() {
        const locale = headerLocale();
        const t = label => translateShell(label, locale);
        for (const region of regions) region.lang = locale;
        const labels = $$('[data-shell-text]');
        for (const template of $$('template[data-rail-links]')) labels.push(...$$('[data-shell-text]', template.content));
        for (const element of labels) {
            const key = element.dataset.shellText;
            const label = t(key);
            element.textContent = label;
            element.lang = hasShellTranslation(key, locale) ? locale : /\p{Script=Arabic}/u.test(label) ? 'ar' : 'en';
        }
        for (const element of controls) {
            const label = t(element.dataset.shellLabel);
            element.setAttribute('aria-label', label);
            if (element.hasAttribute('title')) element.title = label;
            if (element.hasAttribute('placeholder')) element.placeholder = label;
        }
        for (const button of railButtons) button.dataset.railTitle = t(button.dataset.railGroup);
        flag.src = 'vendor/flag-icons/flags/4x3/' + shellLocales[locale].flag + '.svg';
        code.textContent = locale.toUpperCase();
        trigger.setAttribute('aria-label', t('Interface language') + ' (' + shellLocales[locale].name + ')');
        for (const button of $$('[data-header-locale]', languages)) {
            button.setAttribute('aria-pressed', String(button.dataset.headerLocale === locale));
        }
        refreshRailTitle();
        syncHeaderProfile(undefined, locale);
        renderInbox();
    }

    handle(languages, 'click', '[data-header-locale]', button => {
        window.bootstrap.Dropdown.getOrCreateInstance(trigger).hide();
        write(localeKey, button.dataset.headerLocale);
        window.ahAppearance.set('dir', shellLocales[button.dataset.headerLocale].direction);
        renderLanguage();
        trigger.focus({preventScroll: true});
    });
    window.addEventListener('storage', event => {
        if (event.key === 'ah-admin:' + localeKey) {
            window.ahAppearance.set('dir', shellLocales[headerLocale()].direction);
            renderLanguage();
        } else if (event.key === 'ah-admin:profile') syncHeaderProfile();
    });
    renderLanguage();
}
