import { $, $$ } from './dom.js';

export function initIconRail(menu, groups, narrow, onChange) {
    const root = document.documentElement;
    const panel = $('[data-rail-panel]', menu);
    const heading = $('h2', panel);
    const headingIcon = $('.ah-rail-heading-icon', heading);
    const headingLabel = $('[data-rail-heading-label]', heading);
    const body = $('.ah-rail-panel-links', panel);
    const buttons = $$('[data-rail-group]', menu);
    const sections = new Map(groups.map(group => {
        const home = $('template[data-rail-links]', group)?.content ?? group;
        return [group.dataset.navigationGroup, { home, links: $('.ah-menu-links', home) }];
    }));
    let last = buttons.find(button => button.hasAttribute('data-current')) || buttons[0];
    let active;
    let tooltips = [];

    function select(button, restore = false) {
        if (active === button) return;
        const previous = active;
        if (previous) {
            const { home, links } = sections.get(previous.dataset.railGroup);
            home.append(links);
            previous.setAttribute('aria-expanded', 'false');
        }
        active = button;
        panel.hidden = !active;
        if (active) {
            last = active;
            headingIcon.replaceChildren($('.bi', active).cloneNode(true));
            headingLabel.textContent = active.dataset.railTitle;
            body.append(sections.get(active.dataset.railGroup).links);
            body.scrollTop = 0;
            const currentLink = $('[aria-current="page"]', body);
            if (currentLink?.getClientRects().length && body.scrollHeight > body.clientHeight) {
                body.scrollTop = Math.max(0, currentLink.getBoundingClientRect().bottom - body.getBoundingClientRect().bottom + 6);
            }
            active.setAttribute('aria-expanded', 'true');
        } else if (restore) {
            previous.focus({ preventScroll: true });
        }
        onChange();
    }

    for (const button of buttons) {
        button.addEventListener('show.bs.tooltip', event => {
            if (root.dataset.railTooltips === 'hide') {
                event.preventDefault();
                return;
            }
            const current = window.bootstrap.Tooltip.getInstance(button);
            for (const tooltip of tooltips) {
                if (tooltip !== current) tooltip.hide();
            }
        });
        button.addEventListener('click', event => {
            if (button === active && !narrow.matches) select(undefined, true);
            else {
                select(button);
                if (event.detail === 0) heading.focus({ preventScroll: true });
            }
        });
    }
    $('[data-rail-close]', panel).addEventListener('click', () => select(undefined, true));

    return {
        open: () => select(last),
        close: restore => select(undefined, restore),
        isOpen: () => Boolean(active),
        refreshTitle: () => {
            if (active) headingLabel.textContent = active.dataset.railTitle;
            tooltips.forEach(tooltip => tooltip.hide());
        },
        hideTooltips: () => tooltips.forEach(tooltip => tooltip.hide()),
        sync: (enabled, changed) => {
            if (enabled && changed) select(last);
            if (!enabled) select(undefined);
            if (enabled && !tooltips.length) {
                tooltips = buttons.map(button => new window.bootstrap.Tooltip(button, {
                    title: () => button.dataset.railTitle, placement: 'auto', delay: { show: 200, hide: 0 }
                }));
            } else if (!enabled && tooltips.length) {
                tooltips.forEach(tooltip => tooltip.dispose());
                tooltips = [];
            }
        }
    };
}
