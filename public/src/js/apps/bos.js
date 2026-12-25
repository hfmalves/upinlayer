import { bosCategories, bosInventory, bosMoney, bosOrder, bosProducts, bosStock, bosTotals, initialBosState } from '../../data/bos.mjs';
import { bosCartLine, bosCategoryButtons, bosProductCard } from '../../markup/bos.mjs';
import { escape, icon } from '../../markup/ui.mjs';
import { $, $$, formValues, handle, hideModal, lowered, read, uid, write } from '../dom.js';

const storageKey = 'bos-register-v1';
const pageSize = 12;
const saleTime = new Intl.DateTimeFormat('en', { dateStyle: 'medium', timeStyle: 'short' });
const itemCount = quantity => `${quantity} ${quantity === 1 ? 'item' : 'items'}`;
const orderNumber = number => `#${String(number).padStart(3, '0')}`;
const activeOrder = state => state.orders.find(order => !order.held && order.number === state.active);

function addOrder(state) {
    const order = bosOrder(state.nextOrder++);
    state.orders.push(order);
    state.active = order.number;
}

function selectOpenOrder(state) {
    state.active = state.orders.find(order => !order.held)?.number ?? null;
    if (state.active === null && state.shiftOpen) addOrder(state);
}

export function initBos(root) {
    const el = name => $(`[data-bos-${name}]`, root);
    const onClick = (name, callback) => handle(root, 'click', `[data-bos-${name}]`, callback);
    const dialog = name => $(`#bos-${name}`, root);
    const form = name => $(`[data-bos-form="${name}"]`, root);
    const text = (name, value) => { el(name).textContent = value; };
    const customerSearch = el('customer-search');
    const search = el('search');
    let state = read(storageKey, initialBosState);
    let category = '';
    let group = '';
    let page = 0;
    let pageCount = 1;
    let selectedSale = '';
    let orderInDialog;
    let paymentDue = 0;
    let confirmation;
    let feedbackTimer;

    function announce(message) {
        clearTimeout(feedbackTimer);
        text('status', message);
        feedbackTimer = setTimeout(() => text('status', ''), 4200);
    }

    async function transact(change) {
        const apply = () => {
            const next = structuredClone(read(storageKey, initialBosState));
            const problem = change(next);
            if (problem) return problem;
            write(storageKey, next);
            return '';
        };
        const problem = navigator.locks
            ? await navigator.locks.request(`ah-admin:${storageKey}`, apply)
            : apply();
        state = read(storageKey, initialBosState);
        render();
        return problem;
    }

    async function changeOrder(number, change) {
        return transact(next => {
            const order = activeOrder(next);
            if (!next.shiftOpen || !order || order.number !== number) return 'This order is no longer active.';
            return change(order, next);
        });
    }

    function renderCatalog(available = bosStock(state)) {
        const query = lowered(search.value);
        const matches = bosProducts.filter(product => (!category || product.category === category) &&
            (!group || product.group === group) && lowered(`${product.name} ${product.id} ${product.barcode}`).includes(query));
        pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
        page = Math.min(page, pageCount - 1);
        text('product-count', `${matches.length} ${matches.length === 1 ? 'product' : 'products'}${group || category ? ` in ${group || category}` : ''}`);
        text('page', `Page ${page + 1} of ${pageCount}`);
        el('products').innerHTML = matches.slice(page * pageSize, (page + 1) * pageSize)
            .map(product => bosProductCard(product, available.get(product.id), state.shiftOpen)).join('');
        el('catalog-empty').hidden = Boolean(matches.length);
        $('[data-bos-page-step="-1"]', root).disabled = page === 0;
        $('[data-bos-page-step="1"]', root).disabled = page >= pageCount - 1;
    }

    function renderCustomer(order) {
        const customer = state.customers.find(entry => entry.id === order?.customer);
        const selected = el('customer-selected');
        selected.hidden = !customer;
        el('customer-tools').hidden = Boolean(customer) || !order;
        selected.innerHTML = customer ? `<span class="ah-bos-customer-avatar">${icon('person')}</span>
          <span><strong>${escape(customer.name)}</strong><small>${escape(customer.email || customer.phone || 'Customer')}</small></span>
          <button type="button" class="btn btn-outline-secondary ah-bos-icon-button" data-bos-customer-remove aria-label="Remove customer">${icon('x-lg')}</button>` : '';

        const query = lowered(customerSearch.value);
        const results = el('customer-results');
        results.hidden = Boolean(customer) || !order || !query;
        if (results.hidden) return;
        const matches = state.customers.filter(({ name, email, phone }) => lowered(`${name} ${email} ${phone}`).includes(query)).slice(0, 5);
        results.innerHTML = matches.length ? matches.map(({ id, name, email, phone }) =>
            `<button class="btn btn-outline-secondary" type="button" data-bos-customer-pick="${escape(id)}"><strong>${escape(name)}</strong>
              <small>${escape(email || phone)}</small></button>`
        ).join('') : '<p class="ah-bos-muted mb-0">No matching customers.</p>';
    }

    function render() {
        const order = activeOrder(state);
        const amounts = bosTotals(order);
        const available = bosStock(state);
        const open = state.orders.filter(entry => !entry.held);
        el('orders').innerHTML = open.map(entry =>
            `<div class="ah-bos-tab${entry === order ? ' is-active' : ''}">
              <button type="button" class="btn ah-bos-tab-name" data-bos-select="${entry.number}" aria-pressed="${entry === order}">Order ${orderNumber(entry.number)}</button>
              <button type="button" class="btn ah-bos-tab-close" data-bos-discard="${entry.number}" aria-label="Discard order ${orderNumber(entry.number)}">${icon('x')}</button>
            </div>`
        ).join('') || '<span class="ah-bos-shift-label">Shift closed</span>';
        el('held-button').querySelector('span').textContent = `Held (${state.orders.filter(entry => entry.held).length})`;
        el('shift').querySelector('span').textContent = state.shiftOpen ? 'Close shift' : 'Open shift';
        el('new').disabled = !state.shiftOpen;
        for (const button of $$('[data-bos-needs-items]', root)) button.disabled = !amounts.quantity;
        for (const button of $$('[data-bos-needs-order]', root)) button.disabled = !order;
        renderCatalog(available);
        renderCustomer(order);
        text('order-number', order ? `Order ${orderNumber(order.number)}` : 'Open a shift to take orders.');
        text('cart-count', itemCount(amounts.quantity));
        text('cart-link', `Cart (${amounts.quantity})`);
        el('lines').innerHTML = amounts.lines.map(line => bosCartLine(line, available.get(line.id))).join('');
        el('lines').hidden = !amounts.quantity;
        el('cart-empty').hidden = Boolean(amounts.quantity) || !state.shiftOpen;
        text('subtotal', bosMoney(amounts.subtotal));
        el('discount-row').hidden = !amounts.discount;
        text('discount', `−${bosMoney(amounts.discount)}`);
        text('tax', bosMoney(amounts.tax));
        text('total', bosMoney(amounts.total));
        if (dialog('held').classList.contains('show')) renderHeld();
        if (dialog('sales').classList.contains('show')) renderSales();
    }

    function renderHeld() {
        const orders = state.orders.filter(order => order.held);
        el('held-list').innerHTML = orders.map(order => {
            const { quantity, total } = bosTotals(order);
            return `<div class="ah-bos-history-row"><span><strong>Order ${orderNumber(order.number)}</strong><small>${itemCount(quantity)} · ${bosMoney(total)}</small></span>
              <button type="button" class="btn btn-outline-secondary" data-bos-resume="${order.number}"${state.shiftOpen ? '' : ' disabled'}>Resume</button></div>`;
        }).join('') || '<p class="ah-bos-muted mb-0">No held orders.</p>';
    }

    function renderSales() {
        const sale = state.sales.find(entry => entry.id === selectedSale);
        $('.modal-title', dialog('sales')).textContent = sale ? `Receipt ${orderNumber(sale.number)}` : 'Sales history';
        if (!sale) {
            el('sales-list').innerHTML = [...state.sales].reverse().map(entry =>
                `<div class="ah-bos-history-row"><span><strong>Receipt ${orderNumber(entry.number)}${entry.returned ? ' · Returned' : ''}</strong>
                  <small>${saleTime.format(entry.created)} · ${escape(entry.payment)}</small></span>
                  <button type="button" class="btn btn-outline-secondary" data-bos-receipt="${entry.id}" aria-label="View receipt ${orderNumber(entry.number)}">${bosMoney(entry.total)}</button></div>`
            ).join('') || '<p class="ah-bos-muted mb-0">Completed sales will appear here.</p>';
            return;
        }
        const row = (label, value) => `<div><dt>${label}</dt><dd>${value}</dd></div>`;
        el('sales-list').innerHTML = `
          <button type="button" class="btn btn-outline-secondary align-self-start" data-bos-receipt="">${icon('arrow-left')} Sales history</button>
          <p class="ah-bos-muted mb-0">${saleTime.format(sale.created)} · ${escape(sale.customer || 'Walk-in')} · ${escape(sale.payment)}${sale.returned ? ' · Returned' : ''}</p>
          <dl class="ah-bos-totals mb-0">
            ${sale.lines.map(line => row(`${line.quantity} × ${escape(line.name)}`, bosMoney(line.quantity * line.price))).join('')}
            ${sale.discount ? row('Discount', `−${bosMoney(sale.discount)}`) : ''}
            ${row('Tax', bosMoney(sale.tax))}
            <div class="ah-bos-grand-total"><dt>Total</dt><dd>${bosMoney(sale.total)}</dd></div>
            ${sale.payment === 'Cash' ? row('Cash received', bosMoney(sale.tender)) + row('Change', bosMoney(sale.tender - sale.total)) : ''}
          </dl>
          ${sale.returned ? '' : `<button type="button" class="btn btn-outline-danger" data-bos-return="${sale.id}">${icon('arrow-counterclockwise')} Return sale</button>`}`;
    }

    function openConfirmation(message, action, origin, success) {
        confirmation = { action, success };
        text('confirm-copy', message);
        $('[data-bos-form-status]', form('confirm')).textContent = '';
        const show = () => window.bootstrap.Modal.getOrCreateInstance(dialog('confirm')).show(origin);
        const other = origin.closest('.modal');
        if (!other) {
            dialog('confirm').addEventListener('hidden.bs.modal', () => {
                const fallback = el('new').disabled ? el('shift') : el('new');
                (root.contains(origin) && !origin.disabled ? origin : fallback).focus();
            }, { once: true });
            show();
            return;
        }
        other.addEventListener('hidden.bs.modal', show, { once: true });
        dialog('confirm').addEventListener('hidden.bs.modal', () => {
            window.bootstrap.Modal.getOrCreateInstance(other).show();
        }, { once: true });
        hideModal(origin);
    }

    async function changeQuantity(id, delta, number = state.active) {
        return changeOrder(number, (order, next) => {
            if (delta > 0 && bosStock(next).get(id) < delta) return 'This product is out of stock.';
            const quantity = (order.items[id] || 0) + delta;
            if (quantity > 0) order.items[id] = quantity;
            else delete order.items[id];
        });
    }

    search.addEventListener('input', () => {
        page = 0;
        renderCatalog();
        el('catalog-scroll').scrollTop = 0;
    });
    customerSearch.addEventListener('input', () => renderCustomer(activeOrder(state)));
    customerSearch.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !customerSearch.value) return;
        customerSearch.value = '';
        renderCustomer(activeOrder(state));
    });

    onClick('category', button => {
        const value = button.dataset.bosCategory;
        if (!value || bosCategories.some(entry => entry.name === value)) {
            category = value;
            group = '';
        } else group = value;
        page = 0;
        el('categories').innerHTML = bosCategoryButtons(category, group);
        renderCatalog();
        el('catalog-scroll').scrollTop = 0;
        $('[data-bos-category][aria-pressed="true"]', root)?.focus();
    });
    onClick('page-step', button => {
        page += Number(button.dataset.bosPageStep);
        renderCatalog();
        el('catalog-scroll').scrollTop = 0;
        if (button.disabled) $('[data-bos-page-step]:not(:disabled)', root)?.focus();
    });
    onClick('add', async button => {
        const id = button.dataset.bosAdd;
        const problem = await changeQuantity(id, 1);
        announce(problem || `${bosInventory.get(id).name} added.`);
        if (document.activeElement === document.body) {
            ($(`[data-bos-add="${id}"]:not(:disabled)`, root) || search).focus();
        }
    });
    onClick('step', async button => {
        const id = button.closest('[data-bos-line]').dataset.bosLine;
        const step = button.dataset.bosStep;
        const problem = await changeQuantity(id, Number(step));
        if (problem) announce(problem);
        if (document.activeElement !== document.body) return;
        const line = $(`[data-bos-line="${id}"]`, root);
        const target = line && ($(`[data-bos-step="${step}"]:not(:disabled)`, line) || $('[data-bos-step="-1"]', line));
        (target || $('[data-bos-step="-1"]', el('lines')) || search).focus();
    });
    onClick('new', async () => {
        customerSearch.value = '';
        const problem = await transact(next => {
            if (!next.shiftOpen) return 'Open a shift to take orders.';
            addOrder(next);
        });
        if (problem) announce(problem);
        else $('[data-bos-select][aria-pressed="true"]', root)?.focus();
    });
    onClick('select', async button => {
        const number = Number(button.dataset.bosSelect);
        if (number === state.active) return;
        customerSearch.value = '';
        const problem = await transact(next => {
            if (!next.orders.some(entry => entry.number === number && !entry.held)) return 'This order is no longer open.';
            next.active = number;
        });
        if (problem) announce(problem);
        $('[data-bos-select][aria-pressed="true"]', root)?.focus();
    });
    onClick('discard', button => {
        const number = Number(button.dataset.bosDiscard);
        openConfirmation(`Discard order ${orderNumber(number)}?`, () => transact(next => {
            next.orders = next.orders.filter(order => order.number !== number || order.held);
            if (next.active === number) selectOpenOrder(next);
        }), button, 'Order discarded.');
    });
    onClick('clear', button => {
        const number = state.active;
        openConfirmation(`Clear all items and adjustments from order ${orderNumber(number)}?`, () =>
            changeOrder(number, order => { Object.assign(order, { items: {}, discount: 0, tax: 0 }); }), button, 'Order cleared.');
    });
    onClick('hold', async () => {
        const problem = await changeOrder(state.active, (order, next) => {
            if (!Object.keys(order.items).length) return 'Add an item before holding this order.';
            order.held = true;
            selectOpenOrder(next);
        });
        customerSearch.value = '';
        renderCustomer(activeOrder(state));
        announce(problem || 'Order held.');
        el('held-button').focus();
    });
    onClick('resume', async button => {
        const problem = await transact(next => {
            const order = next.orders.find(entry => entry.number === Number(button.dataset.bosResume) && entry.held);
            if (!next.shiftOpen || !order) return 'This order can no longer be resumed.';
            order.held = false;
            next.active = order.number;
        });
        if (!problem) {
            customerSearch.value = '';
            renderCustomer(activeOrder(state));
            hideModal(dialog('held'));
        }
        announce(problem || 'Order resumed.');
    });
    onClick('customer-pick', async button => {
        const problem = await changeOrder(state.active, order => { order.customer = button.dataset.bosCustomerPick; });
        if (problem) announce(problem);
        customerSearch.value = '';
        renderCustomer(activeOrder(state));
        el('customer-remove')?.focus();
    });
    onClick('customer-remove', async () => {
        const problem = await changeOrder(state.active, order => { order.customer = ''; });
        if (problem) announce(problem);
        customerSearch.focus();
    });
    onClick('shift', async button => {
        if (state.shiftOpen) {
            openConfirmation('Close this shift? Held orders will be available when you reopen it.', () => transact(next => {
                if (next.orders.some(order => !order.held && Object.keys(order.items).length)) {
                    return 'Complete, hold, or discard the open orders before closing the shift.';
                }
                next.shiftOpen = false;
                next.orders = next.orders.filter(order => order.held);
                next.active = null;
            }), button, 'Shift closed.');
            return;
        }
        await transact(next => {
            if (!next.shiftOpen) {
                next.shiftOpen = true;
                selectOpenOrder(next);
            }
        });
        announce('Shift opened.');
    });
    onClick('receipt', button => {
        selectedSale = button.dataset.bosReceipt;
        renderSales();
        ($('[data-bos-receipt]', dialog('sales')) || $('.btn-close', dialog('sales'))).focus();
    });
    onClick('return', button => {
        const id = button.dataset.bosReturn;
        openConfirmation('Return the full sale and put every item back in stock?', () => transact(next => {
            const sale = next.sales.find(entry => entry.id === id);
            if (!sale || sale.returned) return 'This sale has already been returned.';
            sale.returned = true;
        }), button, 'Sale returned and stock updated.');
    });

    root.addEventListener('show.bs.modal', event => {
        const name = event.target.id.slice(4);
        const editor = form(name);
        if (name === 'held') renderHeld();
        if (name === 'sales') {
            if (event.relatedTarget) selectedSale = '';
            renderSales();
        }
        if (!editor || name === 'confirm') return;
        editor.reset();
        $('[data-bos-form-status]', editor)?.replaceChildren();
        orderInDialog = state.active;
        const order = activeOrder(state);
        if (name === 'adjustment' && order) {
            editor.elements.discount.value = order.discount;
            editor.elements.tax.value = order.tax;
        }
        if (name === 'payment') {
            paymentDue = bosTotals(order).total;
            editor.elements.tender.value = (paymentDue / 100).toFixed(2);
            text('payment-total', bosMoney(paymentDue));
            updatePayment();
        }
        if (name === 'calculator') text('calculation', '—');
    });
    root.addEventListener('shown.bs.modal', event => {
        $('form input:not([type="radio"])', event.target)?.focus();
    });

    function updatePayment() {
        const editor = form('payment');
        const cash = editor.elements.payment.value === 'Cash';
        el('cash-fields').hidden = !cash;
        el('card-note').hidden = cash;
        editor.elements.tender.disabled = !cash;
        const tender = Math.round(Number(editor.elements.tender.value) * 100);
        text('change', bosMoney(Math.max(0, tender - paymentDue)));
    }
    form('payment').addEventListener('input', updatePayment);

    const submit = {
        scan: async values => {
            const code = lowered(values.code);
            const product = bosProducts.find(entry => entry.barcode === code || lowered(entry.id) === code);
            if (!product) return 'No product matches that barcode or SKU.';
            const problem = await changeQuantity(product.id, 1, orderInDialog);
            if (!problem) announce(`${product.name} added.`);
            return problem;
        },
        customer: values => {
            const name = values.name.trim();
            if (!name) return 'Enter a customer name.';
            return changeOrder(orderInDialog, (order, next) => {
                const email = values.email.trim();
                if (email && next.customers.some(entry => lowered(entry.email) === lowered(email))) return 'A customer with this email already exists.';
                const id = uid();
                next.customers.push({ id, name, email, phone: values.phone.trim() });
                order.customer = id;
                customerSearch.value = '';
            });
        },
        adjustment: values => changeOrder(orderInDialog, order => {
            order.discount = Number(values.discount);
            order.tax = Number(values.tax);
        }),
        payment: async values => {
            const id = uid();
            const expectedTotal = paymentDue;
            const problem = await changeOrder(orderInDialog, (order, next) => {
                const { lines, total, discount, tax } = bosTotals(order);
                const tender = values.payment === 'Cash' ? Math.round(Number(values.tender) * 100) : total;
                if (!lines.length) return 'Add at least one item before checkout.';
                if (total !== expectedTotal) return 'The order total changed. Reopen checkout to review the new total.';
                if (tender < total) return `The amount received must be at least ${bosMoney(total)}.`;
                next.sales.push({
                    id, number: order.number, total, discount, tax, tender, payment: values.payment, created: Date.now(),
                    customer: next.customers.find(entry => entry.id === order.customer)?.name || '',
                    lines: lines.map(({ id, name, quantity, price }) => ({ id, name, quantity, price }))
                });
                next.orders = next.orders.filter(entry => entry !== order);
                selectOpenOrder(next);
            });
            if (problem) return problem;
            customerSearch.value = '';
            renderCustomer(activeOrder(state));
            selectedSale = id;
            dialog('payment').addEventListener('hidden.bs.modal', () => {
                window.bootstrap.Modal.getOrCreateInstance(dialog('sales')).show();
            }, { once: true });
            dialog('sales').addEventListener('hidden.bs.modal', () => search.focus(), { once: true });
            announce('Sale completed.');
            return '';
        },
        confirm: async () => {
            const problem = await confirmation.action();
            if (!problem) announce(confirmation.success);
            return problem;
        }
    };
    for (const [name, save] of Object.entries(submit)) {
        const editor = form(name);
        editor.addEventListener('submit', async event => {
            event.preventDefault();
            const button = $('button[type="submit"]', editor);
            if (button.disabled) return;
            button.disabled = true;
            try {
                const problem = await save(formValues(editor));
                $('[data-bos-form-status]', editor).textContent = problem || '';
                if (!problem) hideModal(editor);
            } finally {
                button.disabled = false;
            }
        });
    }
    form('calculator').addEventListener('submit', event => {
        event.preventDefault();
        const { first, second, operator } = formValues(event.currentTarget);
        const a = Number(first);
        const b = Number(second);
        const operations = { '+': () => a + b, '-': () => a - b, '*': () => a * b, '/': () => a / b };
        const result = operations[operator]();
        text('calculation', Number.isFinite(result) ? String(Number(result.toPrecision(12))) : 'Result is undefined');
    });

    const fullscreen = el('fullscreen');
    const expanded = () => document.fullscreenElement === root || root.classList.contains('is-expanded');
    function syncFullscreen() {
        const active = expanded();
        const label = active ? 'Exit fullscreen' : 'Enter fullscreen';
        fullscreen.setAttribute('aria-label', label);
        fullscreen.title = label;
        fullscreen.innerHTML = icon(active ? 'fullscreen-exit' : 'arrows-fullscreen');
    }
    function setExpanded(active) {
        root.classList.toggle('is-expanded', active);
        document.body.classList.toggle('ah-bos-expanded', active);
        syncFullscreen();
    }
    fullscreen.addEventListener('click', async () => {
        if (root.classList.contains('is-expanded')) {
            setExpanded(false);
            return;
        }
        if (!document.fullscreenEnabled) {
            setExpanded(true);
            return;
        }
        try {
            if (document.fullscreenElement === root) await document.exitFullscreen();
            else await root.requestFullscreen();
        } catch {
            setExpanded(document.fullscreenElement !== root);
        }
    });
    document.addEventListener('fullscreenchange', syncFullscreen);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && root.classList.contains('is-expanded') && !$('.modal[aria-modal="true"]', root)) {
            setExpanded(false);
            fullscreen.focus();
        }
    });
    window.addEventListener('storage', event => {
        if (event.key !== null && event.key !== `ah-admin:${storageKey}`) return;
        state = read(storageKey, initialBosState);
        render();
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        state = read(storageKey, initialBosState);
        render();
    });

    el('categories').innerHTML = bosCategoryButtons('', '');
    render();
}
