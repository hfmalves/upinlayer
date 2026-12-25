import { avatar, badge, empty, escape, field, icon, metric, money, select, table } from '../../markup/ui.mjs';
import { invoiceSeed, people } from '../../data/demo.mjs';
import { lineTotal as total } from '../../data/operations.mjs';
import { $, $$, formValues, handle, hideModal, localDate, lowered, notice, read, status, uid, write } from '../dom.js';
import { pagination } from './pagination.js';

const queryId = () => new URLSearchParams(location.search).get('id');
const userTone = { Active:'success', Offline:'secondary', Invited:'warning' };
const invoiceTone = { Due:'warning', Overdue:'danger', Paid:'success', Draft:'secondary', Cancelled:'secondary' };
const invoiceGlyph = { Due:'hourglass-split', Overdue:'exclamation-circle', Paid:'check2-circle' };
const dateFormat = new Intl.DateTimeFormat('en-US',{ month:'short', day:'numeric', year:'numeric' });
const identity = (name,email,tone) => `<div class="ah-app-identity">${avatar(name,tone)}
  <div class="text-break"><strong>${escape(name)}</strong><small class="d-block ah-muted">${escape(email)}</small></div></div>`;
const formatDate = date => {
    const parsed = new Date(date + 'T00:00:00');
    return `<time datetime="${escape(date)}">${Number.isNaN(parsed.getTime()) ? escape(date) : dateFormat.format(parsed)}</time>`;
};
const detailsLink = record => `<a class="btn btn-sm btn-outline-secondary" href="app-user.html?id=${encodeURIComponent(record.id)}">Details ${icon('arrow-up-right')}</a>`;
const removeUser = member => `<button type="button" class="btn btn-sm btn-outline-secondary ah-icon-action"
  data-remove-user="${escape(member.id)}" aria-label="Delete ${escape(member.name)}" title="Delete user">${icon('trash3')}</button>`;

function prepareConfirmation(root) {
    const form = $('[data-record-confirm]',root);
    const dialog = form.closest('.modal');
    const modal = window.bootstrap.Modal.getOrCreateInstance(dialog);
    let confirm;
    let origin;
    form.addEventListener('submit',event => {
        event.preventDefault();
        const action = confirm;
        confirm = undefined;
        action?.();
        hideModal(form);
    });
    dialog.addEventListener('hidden.bs.modal',() => {
        origin?.focus({ preventScroll:true });
        confirm = undefined;
        origin = undefined;
    });
    return (trigger,title,question,label,callback) => {
        $('[data-record-question]',form).textContent = question;
        $('button[type="submit"]',form).textContent = label;
        $('.modal-title',dialog).textContent = title;
        confirm = callback;
        origin = trigger;
        modal.show(trigger);
    };
}

function updateMember(data,records,id) {
    data.name = data.name.trim();
    data.email = data.email.trim();
    data.department = data.department.trim();
    if (!data.name || !data.department) return 'Enter a name and team.';
    if (records.some(record => record.id !== id && lowered(record.email) === lowered(data.email))) {
        return 'That email is already in the directory.';
    }
    return '';
}

export function initUsers(root) {
    const list = $('[data-users-list]',root);
    const search = $('[data-users-search]',root);
    const filter = $('[data-users-filter]',root);
    const role = $('[data-users-role]',root);
    const team = $('[data-users-team]',root);
    const sort = $('[data-users-sort]',root);
    const form = $('[data-add-user]',root);
    const summary = $('[data-user-summary]',root);
    const layoutButtons = $$('[data-user-layout]',root);
    const confirm = prepareConfirmation(root);
    const pages = pagination(root,render);
    let records = read('users',people);
    let layout = 'list';

    function render() {
        const priorTeam = team.value;
        const teams = ['All teams',...new Set(records.map(record => record.department).sort())];
        team.replaceChildren(...teams.map(name => new Option(name)));
        if (teams.includes(priorTeam)) team.value = priorTeam;
        summary.innerHTML = [
            metric('Team members',records.length,'people',''),
            metric('Active',records.filter(record => record.status === 'Active').length,'person-check','','success'),
            metric('Invited',records.filter(record => record.status === 'Invited').length,'envelope','','warning'),
            metric('Offline',records.filter(record => record.status === 'Offline').length,'moon','','secondary')
        ].join('');
        const term = lowered(search.value);
        const matches = pages.slice(records.filter(record => (filter.value === 'All statuses' || record.status === filter.value) &&
            (role.value === 'All roles' || record.role === role.value) &&
            (team.value === 'All teams' || record.department === team.value) &&
            lowered([record.name,record.email,record.department,record.role].join(' ')).includes(term)).sort((a,b) => {
            if (sort.value === 'Team') return a.department.localeCompare(b.department) || a.name.localeCompare(b.name);
            return sort.value === 'Name Z–A' ? b.name.localeCompare(a.name) : a.name.localeCompare(b.name);
        }));
        if (!matches.length) {
            list.innerHTML = empty('No matching users','Try a different name, team or status.','','people');
            return;
        }
        list.innerHTML = layout === 'cards' ? `<div class="ah-directory-cards">${matches.map(record => `<article class="ah-directory-card">
            ${identity(record.name,record.email,record.role === 'Admin' ? 'purple' : 'blue')}
            <p class="ah-muted mb-2">${escape(record.role)} · ${escape(record.department)}</p>
            <div class="ah-directory-card-footer">${badge(record.status,userTone[record.status])}
              <div class="ah-app-row-actions">${detailsLink(record)}${removeUser(record)}</div></div>
        </article>`).join('')}</div>` : table(['Name','Role','Team','Status','Action'],matches.map(record => [
            identity(record.name,record.email,record.role === 'Admin' ? 'purple' : 'blue'),
            escape(record.role),escape(record.department),badge(record.status,userTone[record.status]),
            `<div class="ah-app-row-actions">${detailsLink(record)}${removeUser(record)}</div>`
        ]));
    }

    search.addEventListener('input',pages.reset);
    for (const control of [filter,role,team,sort]) control.addEventListener('change',pages.reset);
    handle(root,'click','[data-user-layout]',button => {
        layout = button.dataset.userLayout;
        for (const option of layoutButtons) {
            option.setAttribute('aria-pressed',String(option === button));
            option.classList.toggle('active',option === button);
        }
        render();
    });
    handle(root,'click','[data-remove-user]',button => {
        const target = records.find(record => record.id === button.dataset.removeUser);
        confirm(button,'Delete user','Remove ' + target.name + ' from the team directory?','Delete user',() => {
            records = read('users',people).filter(record => record.id !== target.id);
            write('users',records);
            render();
            notice('User removed from the directory.');
        });
    });
    form.addEventListener('submit',event => {
        event.preventDefault();
        const member = formValues(form);
        records = read('users',people);
        const error = updateMember(member,records);
        if (error) { status(form,error,'danger'); return; }
        records.push({ ...member, id:uid(), status:'Invited' });
        write('users',records);
        form.reset();
        status(form,'');
        filter.value = 'All statuses';
        role.value = 'All roles';
        team.value = 'All teams';
        search.value = member.name;
        hideModal(form);
        pages.reset();
        notice('User added to the demo directory.');
    });
    window.addEventListener('pageshow',event => {
        if (event.persisted) { records = read('users',people); render(); }
    });
    render();
}

export function initUserDetail(root) {
    const records = read('users',people);
    const member = records.find(record => record.id === (queryId() || records[0]?.id));
    const profile = $('[data-user-profile]',root);
    const confirm = prepareConfirmation(root);
    if (!member) {
        profile.innerHTML = empty('User not found','Choose an existing member from the team directory.',
            '<a class="btn btn-outline-primary" href="app-users.html">Open users</a>','person');
        return;
    }
    profile.innerHTML = `<form class="ah-stack">
      <div class="ah-member-summary">${avatar(member.name)}<div><h3 data-member-name>${escape(member.name)}</h3>
        <p class="ah-muted mb-0" data-member-description>${escape(member.email)} · ${escape(member.department)}</p></div>
        <span data-member-status>${badge(member.status,userTone[member.status])}</span></div>
      <div class="ah-form-columns">
        ${field('Full name','name','text','required maxlength="80"')}${field('Email','email','email','required')}
        ${field('Team','department','text','required maxlength="60"')}
        ${select('Role','role',['Viewer','Editor','Analyst','Admin'])}${select('Status','status',['Active','Offline','Invited'])}</div>
      <div class="ah-actions"><button type="submit" class="btn btn-primary">Save changes</button>
        <a class="btn btn-outline-secondary" href="app-users.html">Cancel</a>
        <button type="button" class="btn btn-outline-danger" data-delete-member>${icon('trash3')} Delete user</button></div>
      <p role="status" class="mb-0 small" data-app-status></p></form>`;
    const form = $('form',profile);
    for (const name of ['name','email','department','role','status']) form.elements.namedItem(name).value = member[name];
    form.addEventListener('submit',event => {
        event.preventDefault();
        const updated = formValues(form);
        const latest = read('users',people);
        const target = latest.find(record => record.id === member.id);
        const error = updateMember(updated,latest,member.id);
        if (!target || error) { status(form,error || 'This user was removed.','danger'); return; }
        Object.assign(target,updated);
        Object.assign(member,updated);
        write('users',latest);
        $('.ah-member-summary .ah-avatar',form).outerHTML = avatar(member.name);
        $('[data-member-name]',form).textContent = member.name;
        $('[data-member-description]',form).textContent = member.email + ' · ' + member.department;
        $('[data-member-status]',form).innerHTML = badge(member.status,userTone[member.status]);
        status(form,'Member updated.','success');
    });
    $('[data-delete-member]',form).addEventListener('click',event => {
        confirm(event.currentTarget,'Delete user','Remove ' + member.name + ' from the team directory?','Delete user',() => {
            write('users',read('users',people).filter(record => record.id !== member.id));
            location.href = 'app-users.html';
        });
    });
}

const invoiceTransitions = {
    submit:{ label:'Submit invoice', glyph:'send', allowed:['Draft'] },
    paid:{ label:'Mark paid', glyph:'check2', allowed:['Due','Overdue'] },
    cancel:{ label:'Cancel invoice', glyph:'x-circle', allowed:['Draft','Due','Overdue'], status:'Cancelled' },
    delete:{ label:'Delete invoice', glyph:'trash3', allowed:['Draft','Due','Overdue','Paid','Cancelled'] }
};

function invoiceAction(record,command,compact) {
    const { label,glyph } = invoiceTransitions[command];
    return `<button type="button" class="btn btn-sm btn-outline-secondary${compact ? ' ah-icon-action' : ''}"
      data-invoice-command="${command}" data-invoice-id="${escape(record.id)}" ${command === 'paid' ? 'data-mark-invoice-paid' : ''}
      aria-label="${label}${compact ? ' ' + escape(record.id) : ''}" title="${label}">${icon(glyph)}${compact ? '' : ' ' + label}</button>`;
}

function invoiceActions(record,compact = false) {
    const id = encodeURIComponent(record.id);
    return `<div class="ah-app-row-actions ah-print-hide">
      <a class="btn btn-sm btn-outline-primary${compact ? ' ah-icon-action' : ''}" href="app-invoice-form.html?id=${id}"
        aria-label="Edit ${escape(record.id)}" title="Edit invoice">${icon('pencil')}${compact ? '' : ' Edit invoice'}</a>
      ${compact ? `<a class="btn btn-sm btn-outline-secondary ah-icon-action" href="app-invoice.html?id=${id}&print=1"
        aria-label="Print ${escape(record.id)}" title="Print invoice">${icon('printer')}</a>` : ''}
      ${Object.entries(invoiceTransitions).filter(([,config]) => config.allowed.includes(record.status))
        .map(([command]) => invoiceAction(record,command,compact)).join('')}
    </div>`;
}

function bindInvoiceActions(root,onSave) {
    const confirm = prepareConfirmation(root);
    handle(root,'click','[data-invoice-command]',button => {
        const command = button.dataset.invoiceCommand;
        const config = invoiceTransitions[command];
        const id = button.dataset.invoiceId;
        const apply = () => {
            const records = read('invoices',invoiceSeed);
            const target = records.find(record => record.id === id);
            if (!target || !config?.allowed.includes(target.status)) return;
            if (command === 'delete') records.splice(records.indexOf(target),1);
            else if (command === 'paid') target.status = 'Paid';
            else if (command === 'submit') target.status = target.due < localDate() ? 'Overdue' : 'Due';
            else target.status = config.status;
            write('invoices',records);
            onSave(records,command);
            notice({ submit:'Invoice submitted.', paid:'Invoice marked paid.', cancel:'Invoice cancelled.', delete:'Invoice deleted.' }[command]);
        };
        if (command === 'delete' || command === 'cancel') {
            const question = command === 'delete' ? 'Delete ' + id + ' from the invoice register?' : 'Cancel ' + id + ' and remove it from receivables?';
            confirm(button,config.label,question,config.label,apply);
        } else apply();
    });
}

export function initInvoices(root) {
    const list = $('[data-invoice-rows]',root);
    const search = $('[data-invoice-search]',root);
    const filter = $('[data-invoice-filter]',root);
    const due = $('[data-invoice-date]',root);
    const sort = $('[data-invoice-sort]',root);
    const pages = pagination(root,render);
    let records = read('invoices',invoiceSeed);
    function render() {
        $('[data-invoice-summary]',root).innerHTML = ['Due','Overdue','Paid','Draft'].map(payment => {
            const matching = records.filter(record => record.status === payment);
            const amount = matching.reduce((sum,record) => sum + total(record.lines),0);
            return metric(payment,money(amount),invoiceGlyph[payment] || 'file-earmark',
                `${matching.length} ${matching.length === 1 ? 'invoice' : 'invoices'}`,invoiceTone[payment]);
        }).join('');
        const term = lowered(search.value);
        const today = localDate();
        const cutoff = new Date();
        cutoff.setDate(cutoff.getDate() + 7);
        const until = localDate(cutoff);
        const matches = pages.slice(records.filter(record => (filter.value === 'All statuses' || record.status === filter.value) &&
            (due.value === 'Any due date' || (due.value === 'Before today' ? record.due < today : record.due >= today && record.due <= until)) &&
            lowered([record.id,record.customer,record.email].join(' ')).includes(term)).sort((a,b) => {
            if (sort.value === 'Due date') return a.due.localeCompare(b.due);
            if (sort.value === 'Amount high to low') return total(b.lines) - total(a.lines);
            if (sort.value === 'Customer A–Z') return a.customer.localeCompare(b.customer);
            return b.id.localeCompare(a.id,undefined,{ numeric:true });
        }));
        list.innerHTML = matches.length ? table(['Invoice','Customer','Due date','Amount','Status','Actions'],matches.map(record => [
            `<a class="fw-bold" href="app-invoice.html?id=${encodeURIComponent(record.id)}">${escape(record.id)}</a>`,
            `<div class="ah-invoice-customer">${identity(record.customer,record.email,'green')}</div>`,
            formatDate(record.due),`<strong class="text-nowrap">${money(total(record.lines))}</strong>`,badge(record.status,invoiceTone[record.status]),
            invoiceActions(record,true)
        ])) : empty('No matching invoices','Try another reference, customer or payment status.','','receipt');
    }
    search.addEventListener('input',pages.reset);
    for (const control of [filter,due,sort]) control.addEventListener('change',pages.reset);
    bindInvoiceActions(root,next => { records = next; render(); });
    window.addEventListener('pageshow',event => {
        if (event.persisted) { records = read('invoices',invoiceSeed); render(); }
    });
    render();
}

export function initInvoiceView(root) {
    const records = read('invoices',invoiceSeed);
    const record = records.find(item => item.id === (queryId() || records[0]?.id));
    const preview = $('[data-invoice-preview]',root);
    if (!record) {
        preview.innerHTML = empty('Invoice not found','Choose an invoice from the register.',
            '<a class="btn btn-outline-primary" href="app-invoices.html">Open register</a>','receipt');
        $('[data-print]',root).hidden = true;
        return;
    }
    function render(current) {
        preview.innerHTML = `<div class="ah-stack ah-invoice-sheet">
      <div class="ah-invoice-banner"><div><p class="ah-muted mb-0">Invoice</p><h3>${escape(current.id)}</h3></div>
        <span data-invoice-payment-state>${badge(current.status,invoiceTone[current.status])}</span></div>
      <dl class="ah-invoice-sheet-details mb-0"><div><dt>Bill to</dt><dd><strong>${escape(current.customer)}</strong><br>${escape(current.email)}</dd></div>
        <div><dt>Payment due</dt><dd>${formatDate(current.due)}</dd></div></dl>
      ${table(['Description','Quantity','Unit price','Amount'],current.lines.map(line =>
        [escape(line.title),escape(line.quantity),money(line.price),money(total([line]))]))}
      <p class="ah-invoice-total mb-0"><span>Invoice total (USD)</span> ${money(total(current.lines))}</p>
      <div class="ah-print-hide ah-actions">${invoiceActions(current)}
      <a class="btn btn-sm btn-outline-secondary" href="accounting-receivables.html">Receivables</a></div></div>`;
    }
    render(record);
    $('[data-print]',root).addEventListener('click', () => window.print());
    if (new URLSearchParams(location.search).get('print') === '1') {
        void document.fonts.ready.then(() => window.print());
    }
    bindInvoiceActions(root,next => {
        const current = next.find(item => item.id === record.id);
        if (current) render(current);
        else location.href = 'app-invoices.html';
    });
}

export function initInvoiceEditor(root) {
    const form = $('[data-invoice-form]',root);
    const lines = $('[data-invoice-lines]',form);
    const output = $('[data-invoice-total]',form);
    const id = queryId();
    const records = read('invoices',invoiceSeed);
    const existing = records.find(item => id === item.id);
    let lineId = 0;

    function readLines() {
        return $$('[data-invoice-line]',lines).map(row => ({
            title: $('[data-line-title]',row).value.trim(),
            quantity: Number($('[data-line-quantity]',row).value),
            price: Number($('[data-line-price]',row).value)
        }));
    }
    function updateTotal() { output.value = money(total(readLines())); }
    function addLine(line = { title:'',quantity:1,price:0 }) {
        const number = ++lineId;
        const row = document.createElement('div');
        row.className = 'ah-invoice-line';
        row.setAttribute('data-invoice-line','');
        row.innerHTML = field('Description','description-' + number,'text','data-line-title required maxlength="120"') +
            field('Quantity','quantity-' + number,'number','data-line-quantity required min="1" max="99999" step="1"') +
            field('Unit price','price-' + number,'number','data-line-price required min="0" max="999999.99" step=".01"') +
            `<button type="button" class="btn btn-outline-secondary" data-remove-line aria-label="Remove line" title="Remove line">${icon('trash3')}</button>`;
        $('[data-line-title]',row).value = line.title;
        $('[data-line-quantity]',row).value = line.quantity;
        $('[data-line-price]',row).value = line.price;
        lines.append(row);
        updateTotal();
    }

    if (id && !existing) {
        form.innerHTML = empty('Invoice not found','Open an invoice from the register to edit it.',
            '<a class="btn btn-outline-primary" href="app-invoices.html">Open register</a>','receipt');
        return;
    }
    form.elements.namedItem('due').value = localDate();
    if (existing) {
        for (const name of ['customer','email','due','status']) form.elements.namedItem(name).value = existing[name];
        existing.lines.forEach(addLine);
    } else addLine();
    $('[data-add-line]',form).addEventListener('click',() => addLine());
    lines.addEventListener('input',updateTotal);
    handle(form,'click','[data-remove-line]',button => {
        if (lines.childElementCount > 1) button.closest('[data-invoice-line]').remove();
        else { status(form,'An invoice needs at least one line.','danger'); return; }
        updateTotal();
    });
    form.addEventListener('submit',event => {
        event.preventDefault();
        const data = formValues(form);
        const items = readLines();
        if (!data.customer.trim() || items.some(item => !item.title)) {
            status(form,'Enter a customer and a description for each line.','danger');
            return;
        }
        const latest = read('invoices',invoiceSeed);
        const editing = latest.find(item => id === item.id);
        if (id && !editing) { status(form,'This invoice was deleted from the register.','danger'); return; }
        const max = Math.max(1042,Number(read('invoice-sequence',0)) || 0,...latest.map(item => Number(item.id.replace('INV-','')) || 0));
        const next = { id:editing?.id || 'INV-' + (max + 1), customer:data.customer.trim(), email:data.email,
            due:data.due, status:data.status, lines:items };
        if (editing) Object.assign(editing,next);
        else {
            latest.unshift(next);
            write('invoice-sequence',max + 1);
        }
        write('invoices',latest);
        location.href = 'app-invoice.html?id=' + encodeURIComponent(next.id);
    });
}
