import { initAuth } from './auth.js';
import { $, $$, handle, lowered } from './dom.js';
import { initAppearance } from './shell.js';

initAppearance();
initAuth();

for (const preview of $$('[data-workspace-preview]')) {
    const tabs = $$('[role="tab"]', preview);
    function showPanel(active) {
        for (const tab of tabs) {
            const selected = tab === active;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
        }
    }

    handle(preview, 'click', '[role="tab"]', showPanel);
    handle(preview, 'keydown', '[role="tab"]', (tab, event) => {
        const index = tabs.indexOf(tab);
        const direction = getComputedStyle(preview).direction === 'rtl' ? -1 : 1;
        const next = { ArrowLeft: index - direction, ArrowRight: index + direction, Home: 0, End: tabs.length - 1 }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        const active = tabs[(next + tabs.length) % tabs.length];
        showPanel(active);
        active.focus();
    });
}

const previews = $$('[data-preview-chart]');
if (previews.length) {
    function drawPreviews() {
        const theme = getComputedStyle(document.documentElement);
        const ink = theme.getPropertyValue('--ah-brand-strong').trim();
        const rule = theme.getPropertyValue('--ah-stroke').trim();
        for (const canvas of previews) {
            const context = canvas.getContext('2d');
            if (!context) continue;
            const series = canvas.dataset.previewChart.split(',').map(Number);
            const { width, height } = canvas;
            const inset = 9;
            const bottom = height - inset;
            const points = series.map((value, index) => ({
                x: inset + index * (width - 2 * inset) / (series.length - 1),
                y: bottom - value * (height - 2 * inset) / 100
            }));
            context.clearRect(0, 0, width, height);
            context.strokeStyle = rule;
            context.lineWidth = 1.35;
            context.beginPath();
            for (let step = 0; step <= 4; step++) {
                const y = inset + step * (height - 2 * inset) / 4;
                context.moveTo(inset, y);
                context.lineTo(width - inset, y);
            }
            context.stroke();

            function trace() {
                context.moveTo(points[0].x, points[0].y);
                for (let index = 1; index < points.length; index++) {
                    const { x, y } = points[index];
                    const previous = points[index - 1];
                    const control = (previous.x + x) / 2;
                    context.bezierCurveTo(control, previous.y, control, y, x, y);
                }
            }
            context.beginPath();
            trace();
            context.lineTo(points.at(-1).x, bottom);
            context.lineTo(points[0].x, bottom);
            context.closePath();
            context.fillStyle = ink;
            context.globalAlpha = .13;
            context.fill();
            context.globalAlpha = 1;
            context.beginPath();
            trace();
            context.strokeStyle = ink;
            context.lineWidth = 3.5;
            context.stroke();
            for (const { x, y } of points) {
                context.beginPath();
                context.arc(x, y, 4.4, 0, Math.PI * 2);
                context.fill();
            }
        }
    }

    drawPreviews();
    document.addEventListener('ah:appearance', drawPreviews);
}

const demo = $('[data-demo-browser]');
if (demo) {
    const buttons = $$('[data-demo-filter]', demo);
    const groups = $$('[data-demo-group]', demo).map(section => ({
        section, items: $$('[data-demo-item]', section).map(link => ({ link, text: lowered(link.textContent) }))
    }));
    const search = $('[data-demo-search]', demo);
    const count = $('[data-demo-count]', demo);
    const empty = $('[data-demo-empty]', demo);
    let filter = 'dashboards';

    function renderExamples() {
        const query = lowered(search.value);
        const terms = query.split(/\s+/);
        let matches = 0;
        for (const { section, items } of groups) {
            let visible = 0;
            const included = filter === 'all' || filter === section.dataset.demoGroup;
            for (const { link, text } of items) {
                const show = included && terms.every(term => text.includes(term));
                link.hidden = !show;
                if (show) visible++;
            }
            section.hidden = visible === 0;
            matches += visible;
        }
        for (const button of buttons) button.setAttribute('aria-pressed', String(button.dataset.demoFilter === filter));
        count.textContent = `${matches} ${matches === 1 ? 'example' : 'examples'}`;
        empty.hidden = matches !== 0;
    }

    function openLinkedGroup() {
        const match = groups.find(({ section }) => location.hash === '#' + section.id);
        if (!match) return;
        search.value = '';
        filter = match.section.dataset.demoGroup;
        renderExamples();
        requestAnimationFrame(() => demo.scrollIntoView({ block: 'start' }));
    }

    handle(demo, 'click', '[data-demo-filter]', button => {
        filter = button.dataset.demoFilter;
        renderExamples();
    });
    search.addEventListener('input', renderExamples);
    window.addEventListener('hashchange', openLinkedGroup);
    openLinkedGroup();
}
