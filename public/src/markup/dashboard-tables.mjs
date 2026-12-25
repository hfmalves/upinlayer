import { adChannelResults, commerceChannelResults, displayValue } from '../data/dashboard.mjs';
import { operationStatus } from '../data/operations.mjs';
import { avatar, badge, escape, table } from './ui.mjs';

export const paidCampaignUrl = (id, period, from = 'ads') =>
    'commerce-campaign.html?' + new URLSearchParams({ id, period, from }).toString();

export function paidChannelsTable(report) {
    return table(['Channel','Spend','Attributed orders','Cost per order','Attributed revenue'],adChannelResults(report).map(item => [
        `<button
  type="button"
  class="btn btn-link ah-dashboard-channel-filter"
  data-paid-channel="${escape(item.name)}"
  aria-label="Filter campaigns by ${escape(item.name)}"
>
  <span class="ah-dashboard-swatch ah-dashboard-${item.tone}" aria-hidden="true"></span>${escape(item.name)}
</button>`,
        displayValue(item.spend,'money'),displayValue(item.orders),displayValue(item.cpa,'currency'),displayValue(item.revenue,'money')
    ]));
}

export function commerceComposition(report) {
    const rows = commerceChannelResults(report);
    const shareLabel = rows.map(item => item.name + ' ' + displayValue(item.share,'percent')).join(', ');
    return `<div class="ah-dashboard-channel-total">
    <strong>${displayValue(report.summary.netSales, 'money')}</strong
    ><span>${displayValue(report.summary.orders)} orders across ${rows.length} channels</span>
  </div>
  <div class="ah-dashboard-composition" role="img" aria-label="${escape(shareLabel)}">
    ${rows.map((item) => `<span class="ah-dashboard-${item.tone}" style="--dash-share:${item.share}%"></span>`).join('')}
  </div>
  <div class="ah-dashboard-channel-list">
    ${rows
      .map(
        (
          item
        ) => `<a class="ah-dashboard-channel-row" href="commerce-orders.html?channel=${encodeURIComponent(item.name)}">
        <span class="ah-dashboard-swatch ah-dashboard-${item.tone}" aria-hidden="true"></span>
        <span><strong>${escape(item.name)}</strong><small>${displayValue(item.orders)} orders</small></span>
        <span class="ah-dashboard-channel-numbers"><strong>${displayValue(item.value, 'money')}</strong><small>${displayValue(item.share, 'percent')}</small></span>
      </a>`
      )
      .join('')}
  </div>`;
}

export function paidTable(rows, period) {
    return rows.length ? table(['Campaign','Delivery','Impressions','Clicks','Orders','Spend','Revenue','ROAS'],rows.map(item => [
        `<div class="ah-dashboard-cell-title">
  <a class="fw-semibold" href="${escape(paidCampaignUrl(item.id, period))}">${escape(item.name)}</a
  ><small>${escape(item.channel)}</small>
</div>`,
        badge(item.status, operationStatus[item.status]), displayValue(item.impressions), displayValue(item.clicks), displayValue(item.orders),
        displayValue(item.spend,'money'), displayValue(item.revenue,'money'), displayValue(item.roas,'multiple')
    ])) : '<p class="ah-muted mb-0">No campaigns match this delivery status.</p>';
}

export function ticketTable(rows) {
    return rows.length ? table(['Issue','Customer','Assignee','Queue','Priority','Status'],rows.map(item => [
        `<div class="ah-dashboard-cell-title">
  <a class="fw-semibold" href="support-ticket.html?id=${encodeURIComponent(item.id)}"
    >${escape(item.subject)}</a
  ><small>${escape(item.id)}</small>
</div>`,
        escape(item.customer),
        `<div class="ah-dashboard-ticket-owner">
  ${avatar(item.owner)}<span>${escape(item.owner)}</span>
</div>`,
        escape(item.queue),
        badge(item.priority, { High:'danger', Normal:'secondary', Low:'light' }[item.priority]),
        badge(item.status, operationStatus[item.status])
    ])) : '<p class="ah-muted mb-0 py-2">No tickets match your filters.</p>';
}
