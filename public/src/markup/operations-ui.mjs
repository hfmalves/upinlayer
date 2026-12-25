import { avatar, badge, escape, icon, money, table } from './ui.mjs';
import { lineTotal, operationStatus, operationTypes } from '../data/operations.mjs';

const state = label => badge(label,operationStatus[label]);
const detailLink = (kind,item,label) => `<a
  class="fw-semibold"
  href="${operationTypes[kind].detail}?id=${encodeURIComponent(item.id)}"
  >${escape(label)}</a
>`;
const person = name => `<span class="ah-table-person"
  >${avatar(name, ['blue', 'green', 'purple'][name.length % 3])}${escape(name)}</span
>`;
const amount = value => `<span class="ah-table-number">${money(value)}</span>`;
const reference = value => `<span class="ah-record-ref">${escape(value)}</span>`;

const format = {
    orders: { headers:['Order','Customer','Placed','Channel','Total','Status'], row:item =>
        [detailLink('orders',item,'#'+item.id),person(item.customer),escape(item.date),escape(item.channel),amount(lineTotal(item.items)),state(item.status)] },
    campaigns: { headers:['Campaign','Channel','Revenue','Spend','Change','Status'], row:item =>
        [detailLink('campaigns',item,item.name),escape(item.channel),amount(item.revenue),amount(item.spend),escape(item.change),state(item.status)] },
    products: { headers:['SKU','Product','Category','Unit price','Stock','Status'], row:item =>
        [reference(item.id),`<strong>${escape(item.name)}</strong>`,escape(item.category),amount(item.price),escape(item.stock),state(item.status)] },
    transactions: { headers:['Reference','Date','Description','Category','Direction','Amount'], row:item =>
        [reference(item.id),escape(item.date),escape(item.description),escape(item.category),state(item.direction),amount(item.amount)] },
    shipments: { headers:['Tracking','Route','Carrier','Latest update','Status'], row:item =>
        [detailLink('shipments',item,item.id),`<span class="ah-route-pair"
  >${escape(item.origin)} ${icon('arrow-right-short')} ${escape(item.destination)}</span
>`,escape(item.carrier),escape(item.updated),state(item.status)] },
    tickets: { headers:['Ticket','Subject','Customer','Owner','Queue','Status'], row:item =>
        [detailLink('tickets',item,item.id),detailLink('tickets',item,item.subject),escape(item.customer),person(item.owner),escape(item.queue),state(item.status)] },
    articles: { headers:['Article','Category','Topic'], row:item =>
        [detailLink('articles',item,item.title),escape(item.category),escape(item.summary)] }
};

export function recordTable(kind, records) {
    const {headers,row} = format[kind];
    return records.length ? table(headers,records.map(row)) : '<p class="ah-muted py-2 mb-0">No records match your filters.</p>';
}

export function invoiceTable(records) {
    return records.length ? table(['Invoice','Customer','Due date','Amount','Status'],records.map(record => [
        `<a class="fw-semibold" href="app-invoice.html?id=${encodeURIComponent(record.id)}"
  >${escape(record.id)}</a
>`,
        escape(record.customer),escape(record.due),money(lineTotal(record.lines)),state(record.status)
    ])) : '<p class="ah-muted py-2 mb-0">No invoices match your filters.</p>';
}

export function reportTable(records) {
    return records.length ? table(['Channel','Region','Sessions','Orders','Revenue','Conversion'],records.map(item => [
        escape(item.name),escape(item.region),item.sessions.toLocaleString('en-US'),item.orders.toLocaleString('en-US'),
        money(item.revenue),(item.orders / item.sessions * 100).toFixed(1) + '%'
    ])) : '<p class="ah-muted py-2 mb-0">No report rows match your filters.</p>';
}
