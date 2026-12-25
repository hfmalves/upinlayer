import { avatar, badge, empty, escape, field, metric, money, select, table, textarea } from '../markup/ui.mjs';
import { invoiceTable, recordTable, reportTable } from '../markup/operations-ui.mjs';
import { invoiceSeed, people } from '../data/demo.mjs';
import { isOutstandingInvoice, channelReports, lineTotal, operationStatus, operationTypes } from '../data/operations.mjs';
import { adCampaignResults, dashboardReport, displayValue, periods } from '../data/dashboard.mjs';
import { recordsFor } from './operation-records.js';
import { $, $$, formValues, handle, hideModal, localDate, lowered, notice, read, status, write } from './dom.js';

const parameters = () => new URLSearchParams(location.search);
const saveRecords = (kind,records) => write('operation-' + kind,records);
const state = label => badge(label,operationStatus[label]);
const edit = label => `<button type="submit" class="btn btn-primary">${escape(label)}</button>`;

function nextId(records,prefix) {
    const high = records.reduce((max,item) => Math.max(max,Number(item.id.slice(prefix.length)) || 0),0);
    return prefix + String(high + 1).padStart(4,'0');
}

const createRecord = {
    transactions(data,records) {
        return { id:nextId(records,'TX-'),date:data.date,description:data.description,category:data.category,direction:data.direction,amount:Number(data.amount) };
    },
    tickets(data,records) {
        return { id:nextId(records,'TK-'),subject:data.subject,customer:data.customer,queue:data.queue,owner:data.owner,priority:data.priority,
            status:'Open',thread:[{author:data.customer,message:data.message}] };
    }
};

export function initOperationList(root) {
    const kind = root.dataset.operationList;
    const type = operationTypes[kind];
    let records = recordsFor(kind);
    const query = $('[data-operation-search]',root);
    const filter = $('[data-operation-filter]',root);
    const queue = $('[data-operation-queue]',root);
    const output = $('[data-operation-table]',root);
    const count = $('[data-operation-count]',root);
    const form = $('[data-operation-create]',root);
    const filterKey = {articles:'category',transactions:'direction'}[kind] || 'status';
    if (type.statuses.includes(parameters().get('status'))) filter.value = parameters().get('status');
    if (kind === 'orders' && parameters().has('channel')) query.value = parameters().get('channel');

    function render() {
        const needle = lowered(query.value);
        const filtered = records.filter(item => {
            const fields = Object.values(item).filter(value => ['number','string'].includes(typeof value));
            const matches = lowered(fields.join(' ')).includes(needle);
            const matchesState = filter.selectedIndex === 0 || item[filterKey] === filter.value;
            const matchesQueue = !queue || queue.selectedIndex === 0 || item.queue === queue.value;
            return matches && matchesState && matchesQueue;
        });
        output.innerHTML = recordTable(kind,filtered);
        count.textContent = `Showing ${filtered.length} of ${records.length} records`;
    }
    query.addEventListener('input',render);
    filter.addEventListener('change',render);
    queue?.addEventListener('change',render);
    if (form) {
        const initializeDate = () => {
            const date = form.elements.namedItem('date');
            if (date) date.value = localDate();
        };
        initializeDate();
        form.addEventListener('submit',event => {
            event.preventDefault();
            const data = Object.fromEntries(Object.entries(formValues(form)).map(([key,value]) => [key,value.trim()]));
            if (Object.values(data).some(value => !value)) {
                status(form,'Complete all fields.','danger');
                return;
            }
            records = recordsFor(kind);
            const record = createRecord[kind](data,records);
            records.unshift(record);
            saveRecords(kind,records);
            hideModal(form);
            form.reset();
            initializeDate();
            status(form,'');
            filter.selectedIndex = 0;
            if (queue) queue.selectedIndex = 0;
            query.value = record.id;
            render();
            notice(kind === 'tickets' ? 'Ticket created.' : 'Transaction recorded.');
        });
    }
    window.addEventListener('pageshow',event => {
        if (event.persisted) { records = recordsFor(kind); render(); }
    });
    render();
}

const summary = entries => `<dl class="ah-record-summary">${entries.map(([name,value]) =>
    `<div><dt>${escape(name)}</dt><dd>${value}</dd></div>`).join('')}</dl>`;
const heading = (title,code,tag) => `<div class="ah-toolbar mb-0"><div><p class="small ah-muted mb-1">${escape(code)}</p>
    <h3 class="h5 mb-0 text-break">${escape(title)}</h3></div>${tag ? state(tag) : ''}</div>`;
const urlLink = (file,label) => `<a class="btn btn-outline-primary" href="${escape(file)}">${escape(label)}</a>`;

const orderTransitions = {
    Processing:['Completed','Failed'], Completed:['Refunded'], Failed:['Processing'], Refunded:[]
};
function orderDetail(item) {
    const controls = orderTransitions[item.status];
    return `<div class="ah-stack">${heading(item.customer,'Order #' + item.id,item.status)}
      ${summary([['Placed',escape(item.date)],['Channel',escape(item.channel)],['Payment',escape(item.payment)]])}
      ${table(['Item','Quantity','Unit price','Amount'],item.items.map(line =>
          [escape(line.name),escape(line.quantity),money(line.price),money(lineTotal([line]))]))}
      <p class="ah-invoice-total mb-0">Order total ${money(lineTotal(item.items))}</p>
      ${controls.length ? `<form class="ah-actions align-items-end" data-operation-update>
        ${select('Update status','status',controls)}${edit('Update order')}</form>` : ''}</div>`;
}

function campaignDetail(item) {
    const options = parameters();
    const period = options.get('period');
    const report = Object.hasOwn(periods,period) ? dashboardReport(period) : null;
    const paid = report && adCampaignResults(report).find(campaign => campaign.id === item.id);
    const view = options.get('from') === 'analytics' ? ['index.html','Return to Analytical'] : ['dashboard-ads.html','Return to Ads performance'];
    return `<div class="ah-stack">${heading(item.name,paid?.channel || item.channel,item.status)}
      <p class="ah-muted mb-0">${escape(item.summary)}</p>
      ${paid ? `<p class="fw-semibold mb-0" data-paid-range>${escape(report.range)}</p>
        <div class="ah-metrics ah-paid-metrics">
          ${metric('Revenue',`<span data-paid-revenue>${displayValue(paid.revenue,'money')}</span>`,'cash-stack','Attributed sales')}
          ${metric('Spend',displayValue(paid.spend,'money'),'credit-card','Campaign cost','secondary')}
          ${metric('Return on ad spend',displayValue(paid.roas,'multiple'),'graph-up','Revenue per dollar spent','success')}
          ${metric('Impressions',displayValue(paid.impressions),'eye','Views of campaign ads')}
          ${metric('Clicks',displayValue(paid.clicks),'cursor','Visits from campaign ads','info')}
          ${metric('Orders',displayValue(paid.orders),'bag-check','Attributed orders','success')}
        </div>` : `<div class="ah-metrics">${metric('Revenue',money(item.revenue),'cash-stack','Attributed sales')}
          ${metric('Spend',money(item.spend),'credit-card','Campaign cost','secondary')}
          ${metric('Return on spend',(item.revenue / item.spend).toFixed(2) + '×','graph-up','Revenue per dollar spent','success')}</div>`}
      <form data-operation-update>
        <input type="hidden" name="status" value="${item.status === 'Active' ? 'Paused' : 'Active'}">
        <div class="ah-actions">${edit(item.status === 'Active' ? 'Pause campaign' : 'Resume campaign')}
        ${paid ? urlLink(view[0] + '?period=' + report.period,view[1]) : ''}</div>
      </form></div>`;
}

function shipmentDetail(item) {
    return `<div class="ah-stack">${heading(item.origin + ' → ' + item.destination,item.id,item.status)}
      ${summary([['Carrier',escape(item.carrier)],['Packages',escape(item.packages)],['Latest update',escape(item.updated)]])}
      <section><h4 class="h6">Tracking history</h4><ol class="ah-timeline">${item.events.map(([time,message]) =>
          `<li><small class="ah-muted">${escape(time)}</small><div>${escape(message)}</div></li>`).join('')}</ol></section>
      <form class="ah-stack" data-operation-update>
        <div class="ah-form-columns">${select('Status','status',operationTypes.shipments.statuses)}
        ${field('Tracking update','message','text','required maxlength="160"')}</div>
        <div class="ah-actions">${edit('Add tracking update')}${urlLink('dashboard-logistics.html','View delivery performance')}</div>
      </form></div>`;
}

function ticketDetail(item) {
    return `<div class="ah-stack">${heading(item.subject,item.id,item.status)}
      ${summary([['Customer',escape(item.customer)],['Queue',escape(item.queue)],['Assignee',escape(item.owner)],['Priority',escape(item.priority)]])}
      <section aria-label="Ticket thread" class="ah-stack">${item.thread.map(response =>
          `<article class="border rounded p-3"><div class="ah-actions mb-2">${avatar(response.author)}<strong>${escape(response.author)}</strong></div>
            <p class="mb-0 text-break" style="white-space:pre-wrap">${escape(response.message)}</p></article>`).join('')}</section>
      <form class="ah-stack" data-operation-update>
        <div class="ah-form-columns">${select('Assignee','owner',people.map(person => person.name))}
          ${select('Status','status',operationTypes.tickets.statuses)}</div>
        ${textarea('Reply','message','maxlength="1400"')}
        <div class="ah-actions">${edit('Save ticket')}${urlLink('support-knowledge.html','Browse knowledge base')}</div>
      </form></div>`;
}

function articleDetail(item) {
    return `<div class="ah-stack">${heading(item.title,item.category)}
      <p>${escape(item.summary)}</p><ol class="mb-0">${item.steps.map(step => `<li class="mb-2">${escape(step)}</li>`).join('')}</ol>
      <div>${urlLink(item.link,item.label)}</div></div>`;
}

const details = {orders:orderDetail,campaigns:campaignDetail,shipments:shipmentDetail,tickets:ticketDetail,articles:articleDetail};
const updateRecord = {
    orders(item,data) {
        if (!orderTransitions[item.status].includes(data.status)) return null;
        item.status = data.status;
        return 'Order status updated.';
    },
    campaigns(item,data) {
        if (!operationTypes.campaigns.statuses.includes(data.status)) return null;
        item.status = data.status;
        return data.status === 'Paused' ? 'Campaign paused.' : 'Campaign resumed.';
    },
    shipments(item,data) {
        const message = data.message.trim();
        if (!message || !operationTypes.shipments.statuses.includes(data.status)) return null;
        const time = new Intl.DateTimeFormat('en-GB',{ day:'numeric',month:'short',hour:'2-digit',minute:'2-digit' }).format(new Date());
        item.status = data.status;
        item.updated = time;
        item.events.unshift([time,message]);
        return 'Tracking updated.';
    },
    tickets(item,data) {
        if (!operationTypes.tickets.statuses.includes(data.status) || !people.some(person => person.name === data.owner)) return null;
        item.status = data.status;
        item.owner = data.owner;
        if (data.message.trim()) item.thread.push({ author:data.owner,message:data.message.trim() });
        return 'Ticket updated.';
    }
};

export function initOperationDetail(root) {
    const kind = root.dataset.operationDetail;
    const type = operationTypes[kind];
    const snapshot = recordsFor(kind);
    const id = parameters().get('id') || snapshot[0]?.id;
    let record = snapshot.find(item => item.id === id);
    const output = $('[data-operation-record]',root);
    if (!record) {
        output.innerHTML = empty('Record not found','Choose a record from the list.',urlLink(type.route,type.title));
        return;
    }
    function render() {
        output.innerHTML = details[kind](record);
        const control = $('select[name="status"]',output);
        if (control && ['shipments','tickets'].includes(kind)) control.value = record.status;
        const owner = $('select[name="owner"]',output);
        if (owner) owner.value = record.owner;
    }
    handle(root,'submit','[data-operation-update]',(form,event) => {
        event.preventDefault();
        const records = recordsFor(kind);
        record = records.find(item => item.id === id);
        if (!record) { status(root,'This record is no longer available.','danger'); return; }
        const message = updateRecord[kind](record,formValues(form));
        if (!message) { status(root,'Choose a valid status and enter the requested details.','danger'); return; }
        saveRecords(kind,records);
        render();
        status(root,message,'success');
        const next = $('[data-operation-update] button',output) || $('h3',output);
        if (next) {
            if (next.tagName === 'H3') next.tabIndex = -1;
            next.focus();
        }
    });
    window.addEventListener('pageshow',event => {
        if (!event.persisted) return;
        record = recordsFor(kind).find(item => item.id === id);
        if (record) render();
    });
    render();
}


const balance = rows => rows.reduce((sum,item) => sum + lineTotal(item.lines),0);
const netTransactions = rows => rows.reduce((sum,item) => sum + Math.round(item.amount * 100) * (item.direction === 'Income' ? 1 : -1),0) / 100;

export function initDashboardPreviews() {
    $$('[data-operation-preview]').forEach(element => {
        const kind = element.dataset.operationPreview;
        element.innerHTML = recordTable(kind,recordsFor(kind).slice(0,5));
    });
    const invoices = $('[data-invoice-preview-list]');
    if (invoices) {
        const records = read('invoices',invoiceSeed);
        invoices.innerHTML = invoiceTable(records.slice(0,5));
        $('[data-invoice-outstanding]').textContent = money(balance(records.filter(isOutstandingInvoice)));
        const openingBalance = 42180 - netTransactions(operationTypes.transactions.records);
        $('[data-current-cash]').textContent = money(openingBalance + netTransactions(recordsFor('transactions')));
    }
}

export function initReceivables(root) {
    const query = $('[data-receivable-query]',root);
    const filter = $('[data-receivable-filter]',root);
    const output = $('[data-receivable-rows]',root);
    function render() {
        const records = read('invoices',invoiceSeed);
        $('[data-receivable-metrics]',root).innerHTML =
            metric('Outstanding',money(balance(records.filter(isOutstandingInvoice))),'receipt','All unpaid invoices') +
            metric('Overdue',money(balance(records.filter(item => item.status === 'Overdue'))),'exclamation-circle','Past due date','warning') +
            metric('Paid',money(balance(records.filter(item => item.status === 'Paid'))),'check2-circle','Recorded payments','success');
        const search = lowered(query.value);
        const visible = records.filter(item => {
            const matches = lowered(item.id + ' ' + item.customer).includes(search);
            const matchingStatus = filter.value === 'All invoices' || (filter.value === 'Outstanding' ? isOutstandingInvoice(item) : item.status === filter.value);
            return matches && matchingStatus;
        });
        output.innerHTML = invoiceTable(visible);
    }
    query.addEventListener('input',render);
    filter.addEventListener('change',render);
    window.addEventListener('pageshow',event => { if (event.persisted) render(); });
    render();
}

export function initReport(root) {
    const period = $('[data-analysis-period]',root);
    const channel = $('[data-analysis-channel]',root);
    const query = $('[data-analysis-query]',root);
    const exportButton = $('[data-export-report]',root);
    const requested = new URLSearchParams(location.search).get('period');
    if (Object.hasOwn(periods,requested)) period.value = periods[requested][0];
    let visible = [];
    function render() {
        const scale = [1,4.15,12.6][period.selectedIndex];
        const needle = lowered(query.value);
        visible = channelReports.filter(item => (channel.selectedIndex === 0 || item.name === channel.value) &&
            lowered(item.name + ' ' + item.region).includes(needle)).map(item => ({
                ...item,sessions:Math.round(item.sessions * scale),orders:Math.round(item.orders * scale),revenue:Math.round(item.revenue * scale)
            }));
        const totals = visible.reduce((sum,item) => ({
            sessions:sum.sessions + item.sessions, orders:sum.orders + item.orders, revenue:sum.revenue + item.revenue
        }),{ sessions:0,orders:0,revenue:0 });
        $('[data-report-totals]',root).innerHTML =
            metric('Sessions',totals.sessions.toLocaleString('en-US'),'activity','Matching report rows') +
            metric('Orders',totals.orders.toLocaleString('en-US'),'bag-check','Matching report rows','success') +
            metric('Revenue',money(totals.revenue),'cash-stack','Matching report rows','info');
        $('[data-analysis-table]',root).innerHTML = reportTable(visible);
        exportButton.disabled = visible.length === 0;
    }
    period.addEventListener('change',render);
    channel.addEventListener('change',render);
    query.addEventListener('input',render);
    exportButton.addEventListener('click',() => {
        const values = [['Channel','Region','Sessions','Orders','Revenue USD'],...visible.map(item =>
            [item.name,item.region,item.sessions,item.orders,item.revenue.toFixed(2)])];
        const csv = values.map(row => row.map(cell => '"' + String(cell).replaceAll('"','""') + '"').join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv],{ type:'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'vanilla-channel-report.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(url),1000);
        status(root,'Report exported.','success');
    });
    render();
}

export function initExampleIndex(root) {
    const query = $('[data-release-query]',root);
    const section = $('[data-release-section]',root);
    const groups = $$('[data-release-group]',root);
    function render() {
        const needle = lowered(query.value);
        let total = 0;
        for (const group of groups) {
            let matched = 0;
            const active = section.selectedIndex === 0 || group.dataset.releaseGroup === section.value;
            for (const item of $$('[data-release-item]',group)) {
                item.hidden = !active || !lowered(item.textContent).includes(needle);
                if (!item.hidden) matched++;
            }
            group.hidden = matched === 0;
            const count = $('.ah-directory-count',group);
            count.textContent = matched;
            count.setAttribute('aria-label',matched + (matched === 1 ? ' page' : ' pages'));
            total += matched;
        }
        $('[data-release-count]',root).textContent = `${total} ${total === 1 ? 'page' : 'pages'}`;
        $('[data-release-empty]',root).hidden = total > 0;
    }
    query.addEventListener('input',render);
    section.addEventListener('change',render);
    render();
}
