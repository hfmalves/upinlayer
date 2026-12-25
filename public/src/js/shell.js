import { $, $$, handle, lowered, notice } from './dom.js';
import { OverlayScrollbars } from 'overlayscrollbars';
import { pagination } from './apps/pagination.js';
import { initIconRail } from './icon-rail.js';
import { headerLocale, initHeaderTools } from './header-tools.js';
import { translateShell } from '../data/shell-language.mjs';

const appearance = () => window.ahAppearance;

export function initAppearance() {
    function sync() {
        const prefs = appearance().get();
        $$('[data-appearance-key]').forEach(button => {
            const selected = prefs[button.dataset.appearanceKey] === button.dataset.appearanceValue;
            button.setAttribute('aria-pressed', String(selected));
            button.classList.toggle('active', selected);
        });
        const dark = document.documentElement.dataset.bsTheme === 'dark';
        $$('[data-theme-toggle]').forEach(button => {
            const glyph = $('i', button);
            glyph.classList.toggle('bi-moon-stars', !dark);
            glyph.classList.toggle('bi-sun', dark);
            const label = dark ? 'Use light mode' : 'Use dark mode';
            if (button.hasAttribute('data-shell-label')) {
                button.dataset.shellLabel = label;
                button.setAttribute('aria-label', translateShell(label, headerLocale()));
            } else {
                button.setAttribute('aria-label', label);
            }
        });
    }
    handle(document, 'click', '[data-appearance-key]', button => appearance().set(button.dataset.appearanceKey, button.dataset.appearanceValue));
    handle(document, 'click', '[data-reset-settings]', () => appearance().reset());
    handle(document, 'click', '[data-theme-toggle]', () =>
        appearance().set('theme', document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark'));
    document.addEventListener('ah:appearance', sync);
    sync();
}

export function initShell() {
    initAppearance();
    const menu = $('#site-menu');
    const toggle = $('[data-menu-toggle]');
    const closeButton = $('[data-menu-close]', menu);
    const main = $('#main-content');
    const root = document.documentElement;
    const narrow = matchMedia('(max-width: 991.98px)');
    const isDrawer = () => narrow.matches || root.dataset.layout === 'none';
    const isRail = () => root.dataset.layout === 'rail';
    const isHorizontal = () => !narrow.matches && root.dataset.layout.startsWith('horizontal');
    const groups = $$('.ah-nav-group');
    const rail = initIconRail(menu, groups, narrow, syncToggle);
    let lastLayout;
    let scroll;
    let expandedLayout = 'vertical';

    function syncToggle() {
        const expanded = isDrawer() ? root.classList.contains('ah-menu-open')
            : isRail() ? rail.isOpen() : root.dataset.layout !== 'compact';
        toggle.setAttribute('aria-controls', isRail() && !isDrawer() ? 'site-rail-panel' : 'site-menu');
        toggle.setAttribute('aria-expanded', String(expanded));
    }

    function drawer(open, restore = false) {
        root.classList.toggle('ah-menu-open', open);
        main.inert = open;
        $('.ah-header').inert = open;
        if (open) {
            if (isRail()) rail.open();
            menu.setAttribute('role','dialog');
            menu.setAttribute('aria-modal','true');
            closeButton.focus();
        } else {
            menu.removeAttribute('role');
            menu.removeAttribute('aria-modal');
            rail.hideTooltips();
            if (restore) toggle.focus();
        }
        syncToggle();
    }

    function syncNavigation() {
        const horizontal = isHorizontal();
        const nativeScroll = horizontal || isRail();
        if (nativeScroll && scroll) {
            scroll.destroy();
            scroll = undefined;
        } else if (!nativeScroll && !scroll) {
            scroll = OverlayScrollbars($('.ah-menu-scroll',menu), {
                overflow: { x:'hidden', y:'scroll' },
                scrollbars: { theme:'os-theme-ah', autoHide:'leave', autoHideDelay:450 }
            });
        }
        const mode = isRail() || horizontal ? root.dataset.layout : 'vertical';
        rail.sync(isRail(), lastLayout !== mode);
        if (lastLayout !== mode) {
            for (const group of groups) group.open = mode === 'vertical' && group.hasAttribute('data-current');
            lastLayout = mode;
        }
        drawer(false);
    }

    toggle.addEventListener('click', () => {
        const current = root.dataset.layout;
        if (isDrawer()) drawer(!root.classList.contains('ah-menu-open'));
        else if (isRail()) {
            if (rail.isOpen()) rail.close();
            else rail.open();
        } else if (current === 'compact') appearance().set('layout', expandedLayout);
        else {
            expandedLayout = current;
            appearance().set('layout','compact');
        }
    });
    $$('[data-menu-close]').forEach(close => close.addEventListener('click', () => drawer(false, true)));
    narrow.addEventListener('change', syncNavigation);
    document.addEventListener('ah:appearance', syncNavigation);
    function fitGroup(group) {
        group.removeAttribute('data-flip-menu');
        const panel = $('.ah-menu-links',group);
        const bounds = panel.getBoundingClientRect();
        panel.style.setProperty('--ah-menu-available',Math.max(0,root.clientHeight - bounds.top - 8) + 'px');
        if (root.dir === 'rtl' ? bounds.left < 0 : bounds.right > root.clientWidth) group.setAttribute('data-flip-menu','');
    }
    for (const group of groups) {
        group.addEventListener('toggle', () => {
            if (isHorizontal() && group.open) {
                for (const other of groups) if (other !== group) other.open = false;
                fitGroup(group);
            }
        });
    }
    function fitOpenGroup() {
        if (!isHorizontal()) return;
        const current = groups.find(group => group.open);
        if (current) fitGroup(current);
    }
    window.addEventListener('resize',fitOpenGroup);
    window.addEventListener('scroll',fitOpenGroup,{passive:true});
    document.addEventListener('click', event => {
        if (isHorizontal() && !menu.contains(event.target)) {
            for (const group of groups) group.open = false;
        }
    });
    document.addEventListener('keydown', event => {
        if (event.defaultPrevented) return;
        if (event.key === 'Escape' && root.classList.contains('ah-menu-open')) {
            event.preventDefault();
            drawer(false, true);
        } else if (event.key === 'Escape' && isRail() && !isDrawer() && rail.isOpen()
            && !$('.modal.show, .offcanvas.show, .offcanvas.showing')) {
            event.preventDefault();
            rail.close(menu.contains(document.activeElement));
        } else if (event.key === 'Escape' && isHorizontal()) {
            const group = groups.find(item => item.open);
            if (group) { group.open = false; $('summary', group).focus(); }
        }
        if (event.key !== 'Tab' || !root.classList.contains('ah-menu-open')) return;
        const focusable = $$('summary, a[href], button', menu).filter(item => item.getClientRects().length);
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    syncNavigation();

    const fullscreen = $('[data-fullscreen]');
    fullscreen.hidden = !document.fullscreenEnabled;
    fullscreen.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else await root.requestFullscreen();
        } catch { notice('Fullscreen is unavailable in this window.','danger'); }
    });
    document.addEventListener('fullscreenchange', () => {
        const active = Boolean(document.fullscreenElement);
        fullscreen.dataset.shellLabel = active ? 'Exit fullscreen' : 'Enter fullscreen';
        fullscreen.setAttribute('aria-label',translateShell(fullscreen.dataset.shellLabel, headerLocale()));
        $('i',fullscreen).className = active ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
    });
    initHeaderTools(rail.refreshTitle);

    const modal = $('#site-search');
    const search = $('#route-search');
    const results = $$('[data-search-item]', modal);
    const empty = $('[data-search-empty]', modal);
    const searchTrigger = $('[data-bs-target="#site-search"]');
    const pages = pagination(modal, renderResults, 5);
    let shortcutOpener;
    let visible = [];
    function renderResults() {
        const query = lowered(search.value);
        visible = pages.slice(results.filter(item => lowered(item.textContent).includes(query)));
        for (const item of results) item.hidden = !visible.includes(item);
        empty.hidden = visible.length > 0;
    }
    renderResults();
    search.addEventListener('input', pages.reset);
    modal.addEventListener('keydown',event => {
        if (!visible.length) return;
        if (event.target === search && event.key === 'Enter') {
            event.preventDefault();
            visible[0].click();
            return;
        }
        if (!['ArrowDown','ArrowUp'].includes(event.key)) return;
        const index = visible.indexOf(document.activeElement);
        if (event.target !== search && index < 0) return;
        event.preventDefault();
        if (event.key === 'ArrowUp' && index === 0) search.focus();
        else {
            const next = event.key === 'ArrowDown' ? (index + 1) % visible.length : (index < 0 ? visible.length - 1 : index - 1);
            visible[next].focus();
        }
    });
    modal.addEventListener('show.bs.modal',event => {
        if (event.relatedTarget) return;
        const active = document.activeElement;
        shortcutOpener = active instanceof HTMLElement && active !== document.body ? active : searchTrigger;
    });
    modal.addEventListener('shown.bs.modal', () => search.focus());
    modal.addEventListener('hidden.bs.modal', () => {
        search.value = '';
        pages.reset();
        if (shortcutOpener) {
            const target = shortcutOpener.getClientRects().length ? shortcutOpener : searchTrigger;
            target.focus({ preventScroll:true });
            shortcutOpener = undefined;
        }
    });
    document.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (!root.classList.contains('ah-menu-open')) window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });
}
