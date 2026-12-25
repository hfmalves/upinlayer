import { $, $$, handle, notice } from './dom.js';
import { initCatalogForms } from './catalog-forms.js';

export function initCatalog() {
    const swatches = $$('[data-token-value]');
    if (swatches.length) {
        const refreshSwatches = () => {
            const theme = getComputedStyle(document.documentElement);
            for (const swatch of swatches) swatch.textContent = theme.getPropertyValue(swatch.dataset.tokenValue).trim();
        };
        refreshSwatches();
        document.addEventListener('ah:appearance',refreshSwatches);
    }
    $$('[data-bs-toggle="tooltip"]').forEach(element => new window.bootstrap.Tooltip(element));
    $$('[data-bs-toggle="popover"]').forEach(element => new window.bootstrap.Popover(element));
    handle(document,'click','[data-toast]',button => notice(button.dataset.toast));
    handle(document,'click','[data-copy-report]',async button => {
        const result = $('[data-copy-status]',button.parentElement);
        try {
            await navigator.clipboard.writeText(new URL('dashboard-reports.html',location.href).href);
            result.textContent = 'Report link copied.';
        } catch {
            result.replaceChildren('Copy the address from ',Object.assign(document.createElement('a'),{href:'dashboard-reports.html',textContent:'Report explorer'}),'.');
        }
    });
    for (const filter of $$('[data-advanced-filter]')) {
        const results = $(`[data-advanced-results="${filter.dataset.advancedFilter}"]`);
        const rows = $$('[data-advanced-row]', results);
        const count = $('[data-advanced-count]', results);
        const update = () => {
            let visible = 0;
            for (const row of rows) {
                row.hidden = Boolean(filter.value) && row.dataset.advancedRow !== filter.value;
                if (!row.hidden) visible++;
            }
            count.textContent = visible === 1 ? '1 result' : `${visible} results`;
        };
        filter.addEventListener('change', update);
        update();
    }
    for (const card of $$('[data-statistics-visitors]')) {
        const samples = JSON.parse(card.dataset.statisticsVisitors);
        const bars = $$('.ah-statistics-pulse > span', card);
        const count = $('[data-statistics-visitors-count]', card);
        let index = 0;
        $('[data-statistics-refresh]', card).addEventListener('click', () => {
            index = (index + 1) % samples.length;
            const sample = samples[index];
            count.value = sample.at(-1);
            bars.forEach((bar, position) => bar.style.setProperty('--stats-visitors', sample[position]));
        });
    }
    initCatalogForms();
}
