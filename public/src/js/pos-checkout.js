import { lineTotal, products } from '../data/operations.mjs';
import { escape, icon, money } from '../markup/ui.mjs';
import { $, $$, handle } from './dom.js';

const inventory = new Map(products.map(item => [item.id, item]));
const quantityLabel = count => `${count} ${count === 1 ? 'item' : 'items'}`;

function orderLine({ id, name, price, quantity, stock }) {
    const displayName = escape(name);
    return `<li data-pos-order-line="${id}">
      <div><strong>${displayName}</strong><small>${money(price)} each</small></div>
      <div class="ah-pos-quantity" role="group" aria-label="${displayName} quantity">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-pos-step="-1" aria-label="${quantity === 1 ? 'Remove' : 'Decrease'} ${displayName}">${icon(quantity === 1 ? 'trash3' : 'dash')}</button>
        <span>${quantity}</span>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-pos-step="1" aria-label="Increase ${displayName}"${quantity >= stock ? ' disabled' : ''}>${icon('plus-lg')}</button>
      </div>
    </li>`;
}

export function initPosCheckout() {
    const checkout = $('[data-pos-checkout]');
    if (!checkout) return;

    const cart = new Map();
    const productButtons = $$('[data-pos-add]', checkout);
    const categories = $$('[data-pos-category]', checkout);
    const items = $('[data-pos-order-items]', checkout);
    const empty = $('[data-pos-empty]', checkout);
    const count = $('[data-pos-item-count]', checkout);
    const total = $('[data-pos-total]', checkout);
    const complete = $('[data-pos-complete]', checkout);
    const feedback = $('[data-pos-feedback]', checkout);
    const firstAvailableProduct = () => productButtons.find(button => !button.hidden && !button.disabled);

    function render() {
        const order = Array.from(cart, ([id, quantity]) => ({ ...inventory.get(id), quantity }));
        items.innerHTML = order.map(orderLine).join('');
        items.hidden = !order.length;
        empty.hidden = Boolean(order.length);
        count.textContent = quantityLabel(order.reduce((sum, line) => sum + line.quantity, 0));
        total.textContent = money(lineTotal(order));
        complete.disabled = !order.length;
        for (const button of productButtons) {
            const id = button.dataset.posAdd;
            button.disabled = (cart.get(id) || 0) >= inventory.get(id).stock;
        }
    }

    function changeQuantity(id, step) {
        const product = inventory.get(id);
        const quantity = Math.max(0, Math.min(product.stock, (cart.get(id) || 0) + step));
        if (quantity) cart.set(id, quantity);
        else cart.delete(id);
        render();
        feedback.textContent = quantity ? `${product.name} in sale: ${quantity}.` : `${product.name} removed.`;
    }

    for (const button of categories) button.addEventListener('click', () => {
        const category = button.dataset.posCategory;
        for (const tab of categories) tab.setAttribute('aria-pressed', String(tab === button));
        for (const product of productButtons) product.hidden = category !== 'All products' && category !== product.dataset.posProductCategory;
    });

    handle(checkout, 'click', '[data-pos-add]', button => {
        changeQuantity(button.dataset.posAdd, 1);
        if (button.disabled) (firstAvailableProduct() || complete).focus();
    });

    handle(items, 'click', '[data-pos-step]', button => {
        const { posOrderLine:id } = button.closest('[data-pos-order-line]').dataset;
        const step = button.dataset.posStep;
        changeQuantity(id, Number(step));
        const line = $$('[data-pos-order-line]', items).find(row => row.dataset.posOrderLine === id);
        const matchingButton = line && $(`[data-pos-step="${step}"]:not(:disabled)`, line);
        const target = matchingButton || (line && $('button:not(:disabled)', line)) ||
            firstAvailableProduct() || categories.find(tab => tab.getAttribute('aria-pressed') === 'true');
        target?.focus();
    });

    complete.addEventListener('click', () => {
        const summary = `${count.textContent}, ${total.textContent}`;
        cart.clear();
        render();
        feedback.textContent = `Sample sale complete. ${summary}.`;
        firstAvailableProduct()?.focus();
    });
}
