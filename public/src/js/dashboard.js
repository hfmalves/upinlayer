import { adCampaignResults, dashboardReport, displayValue, periods, regions, reportChange, split, supportQueues } from '../data/dashboard.mjs';
import { commerceComposition, paidCampaignUrl, paidChannelsTable, paidTable, ticketTable } from '../markup/dashboard-tables.mjs';
import { mountDashboardApex } from './dashboard-apex.js';
import { dashboardChartSettings } from './dashboard-chart-settings.js';
import { dashboardExampleChart } from './dashboard-examples.js';
import { $, $$, handle, lowered } from './dom.js';
import { recordsFor } from './operation-records.js';

const rankNames = { sales:regions, opened:supportQueues };

function renderIndicators(root, report) {
    $$('[data-dashboard-value]',root).forEach(element => {
        const values = element.hasAttribute('data-dashboard-previous') ? report.previous : report.summary;
        element.textContent = displayValue(values[element.dataset.dashboardValue],element.dataset.unit);
    });
    $$('[data-dashboard-delta]',root).forEach(element => {
        const key = element.dataset.dashboardDelta;
        const change = reportChange(report,key,element.dataset.unit);
        element.textContent = change.label;
        element.dataset.gain = String(element.dataset.positive === 'down' ? change.value <= 0 : change.value >= 0);
        element.dataset.neutral = String(change.unchanged);
        element.setAttribute('aria-label',element.textContent + ' versus the previous period');
    });
    $$('[data-dashboard-progress]',root).forEach(element => {
        element.value = report.summary[element.dataset.dashboardProgress];
    });
    const ads = $('[data-dashboard-ads-link]',root);
    if (ads) ads.href = 'dashboard-ads.html?period=' + report.period;
    const commerce = $('[data-dashboard-commerce-composition]',root);
    if (commerce) commerce.innerHTML = commerceComposition(report);
    $$('[data-dashboard-rank]',root).forEach(list => {
        const key = list.dataset.dashboardRank;
        const items = key === 'adRevenue' ? adCampaignResults(report).map(item => ({ ...item, value:item.revenue })) : split(rankNames[key],report.summary[key]);
        const values = new Map(items.map(item => [item.name,item]));
        $$('[data-dashboard-rank-item]',list).forEach(row => {
            const item = values.get(row.dataset.dashboardRankItem);
            $('[data-dashboard-rank-value]',row).textContent = displayValue(item.value,row.dataset.unit);
            if (key === 'adRevenue') $('a',row).href = paidCampaignUrl(item.id,report.period,'analytics');
        });
    });
}

function setupTickets(root) {
    const query = $('[data-dashboard-ticket-query]',root);
    if (!query) return () => {};
    const status = $('[data-dashboard-ticket-status]',root);
    const queue = $('[data-dashboard-ticket-queue]',root);
    const output = $('[data-dashboard-ticket-results]',root);
    const previous = $('[data-dashboard-ticket-prev]',root);
    const next = $('[data-dashboard-ticket-next]',root);
    const count = $('[data-dashboard-ticket-count]',root);
    const perPage = 3;
    let page = 0;
    function render() {
        const needle = lowered(query.value);
        const results = recordsFor('tickets').filter(item => (
            (status.selectedIndex === 0 || item.status === status.value) &&
            (queue.selectedIndex === 0 || item.queue === queue.value) &&
            lowered([item.id,item.subject,item.customer,item.owner,item.priority].join(' ')).includes(needle)
        ));
        page = Math.min(page,Math.max(0,Math.ceil(results.length / perPage) - 1));
        const offset = page * perPage;
        const visible = results.slice(offset,offset + perPage);
        output.innerHTML = ticketTable(visible);
        count.textContent = results.length ? `${offset + 1}–${offset + visible.length} of ${results.length} tickets` : '0 tickets';
        previous.disabled = page === 0;
        next.disabled = offset + perPage >= results.length;
    }
    const reset = () => { page = 0; render(); };
    query.addEventListener('input',reset);
    status.addEventListener('change',reset);
    queue.addEventListener('change',reset);
    previous.addEventListener('click',() => { page--; render(); });
    next.addEventListener('click',() => { page++; render(); });
    return render;
}

function setupCampaigns(root) {
    const delivery = $('[data-dashboard-campaign-filter]',root);
    if (!delivery) return () => {};
    const table = $('[data-dashboard-campaign-table]',root);
    const count = $('[data-dashboard-campaign-count]',root);
    const channel = $('[data-dashboard-campaign-channel]',root);
    const channelResults = $('[data-dashboard-paid-channels]',root);
    let report;
    function render() {
        const statuses = new Map(recordsFor('campaigns').map(item => [item.id,item.status]));
        const rows = adCampaignResults(report)
            .map(item => ({ ...item,status:statuses.get(item.id) || item.status }))
            .filter(item => (delivery.selectedIndex === 0 || item.status === delivery.value) &&
                (channel.selectedIndex === 0 || item.channel === channel.value));
        table.innerHTML = paidTable(rows,report.period);
        count.textContent = rows.length + (rows.length === 1 ? ' campaign' : ' campaigns');
    }
    delivery.addEventListener('change',render);
    channel.addEventListener('change',render);
    handle(channelResults,'click','[data-paid-channel]',button => {
        channel.value = button.dataset.paidChannel;
        render();
        channel.focus();
    });
    return value => {
        report = value;
        channelResults.innerHTML = paidChannelsTable(report);
        render();
    };
}

function initDashboardExampleCharts(ApexCharts) {
    const selector = '[data-dashboard-example-chart]';
    if (!$(selector)) return;
    const period = $('[data-report-period]');
    const requested = new URLSearchParams(location.search).get('period');
    if (period && Object.hasOwn(periods,requested)) period.value = requested;
    const render = mountDashboardApex(document.documentElement,ApexCharts,selector,dashboardExampleChart);
    const update = () => render(period?.value || 'week');
    period?.addEventListener('change',update);
    document.addEventListener('ah:appearance',update);
    window.addEventListener('pageshow',event => { if (event.persisted) update(); });
    update();
}

export function initDashboard(ApexCharts) {
    initDashboardExampleCharts(ApexCharts);
    const root = $('[data-dashboard]');
    const period = $('[data-report-period]');
    if (!root || !period) return;
    const range = $('[data-dashboard-range]');
    const buttons = $$('[data-dashboard-chart-mode]',root);
    const renderCharts = mountDashboardApex(root,ApexCharts,'[data-dashboard-chart]',dashboardChartSettings);
    const renderTickets = setupTickets(root);
    const renderCampaigns = setupCampaigns(root);
    const explorerLinks = $$('a[href="dashboard-reports.html"]');
    const requested = new URLSearchParams(location.search).get('period');
    if (Object.hasOwn(periods,requested)) period.value = requested;
    let report = dashboardReport(period.value);
    let mode = buttons[0]?.dataset.dashboardChartMode;
    function updateCharts() {
        for (const {dataset:{dashboardChartMode:name}} of buttons) {
            const slot = $(`[data-dashboard-chart="${name}"]`,root);
            if (slot) slot.parentElement.hidden = name !== mode;
        }
        renderCharts(report);
    }
    function render() {
        if (range) range.textContent = report.range;
        for (const link of explorerLinks) {
            link.href = report.period === 'week' ? 'dashboard-reports.html' : 'dashboard-reports.html?period=' + report.period;
        }
        renderIndicators(root,report);
        updateCharts();
        renderTickets();
        renderCampaigns(report);
    }
    period.addEventListener('change',() => {
        report = dashboardReport(period.value);
        render();
    });
    buttons.forEach(button => button.addEventListener('click',() => {
        mode = button.dataset.dashboardChartMode;
        buttons.forEach(item => item.setAttribute('aria-pressed',String(item === button)));
        updateCharts();
    }));
    document.addEventListener('ah:appearance',updateCharts);
    window.addEventListener('pageshow',event => { if (event.persisted) render(); });
    render();
}
