import { bosCategories, bosMoney } from '../data/bos.mjs';
import { escape, field, icon, modal } from './ui.mjs';

const button = (label, glyph, attrs, classes = 'btn-outline-secondary') =>
    `<button type="button" class="btn ${classes}" ${attrs}>
  ${icon(glyph)} <span>${label}</span>
</button>`;
const trigger = (label, glyph, id, attrs = '', classes) =>
    button(label, glyph, `data-bs-toggle="modal" data-bs-target="#bos-${id}" ${attrs}`, classes);
const submit = label => `<button type="submit" class="btn btn-primary">${label}</button>`;
const search = (label, placeholder, attrs) => `<label class="ah-bos-search">
  <span class="visually-hidden">${label}</span>${icon('search')}
  <input type="search" class="form-control" placeholder="${placeholder}" autocomplete="off" ${attrs} />
</label>`;
const formStatus = '<p class="ah-bos-form-status mb-0" role="status" data-bos-form-status></p>';
const photo = (key, lazy = false) => `<img src="assets/images/bos/${key}.webp" alt="" width="360" height="360"${lazy ? ' loading="lazy"' : ''}>`;

export function bosProductCard(product, available, shiftOpen) {
    const { id, name, group, price } = product;
    return `<button
  type="button"
  class="btn ah-bos-product"
  data-bos-add="${id}"
  ${available && shiftOpen ? '' : ' disabled'}
  aria-label="Add ${escape(name)} to order"
>
  <span class="ah-bos-product-photo"
    >${photo(product.photo, true)}
    <small class="ah-bos-stock${available ? '' : ' is-empty'}"
      >${available ? `${available} left` : 'Sold out'}</small
    >
  </span>
  <span class="ah-bos-product-copy"
    ><small>${id} <span aria-hidden="true">/</span> ${escape(group)}</small
    ><strong>${escape(name)}</strong></span
  >
  <span class="ah-bos-product-foot"
    ><strong>${bosMoney(price)}</strong
    ><span class="ah-bos-add" aria-hidden="true">${icon('plus-lg')}</span></span
  >
</button>`;
}

export function bosCategoryButtons(active, group) {
    const category = bosCategories.find(item => item.name === active);
    const choices = category
        ? [['', 'arrow-left', 'All categories'], [active, category.icon, `All ${active.toLowerCase()}`], ...category.groups.map(name => [name, '', name])]
        : [['', 'grid', 'All items'], ...bosCategories.map(({ name, icon: glyph }) => [name, glyph, name])];
    return choices.map(([value, glyph, label]) =>
        `<button
  type="button"
  class="btn btn-outline-secondary ah-bos-category"
  data-bos-category="${escape(value)}"
  aria-pressed="${value === (group || active)}"
>
  ${glyph ? icon(glyph) : ''} ${escape(label)}
</button>`
    ).join('');
}

export function bosCartLine({ id, name, price, quantity, photo: key }, available) {
    return `<li class="ah-bos-line" data-bos-line="${id}">
  <span class="ah-bos-line-photo">${photo(key)}</span>
  <div class="ah-bos-line-copy"><strong>${escape(name)}</strong><small>${bosMoney(price)} each</small></div>
  <div class="ah-bos-line-end">
    <div class="ah-bos-quantity" role="group" aria-label="${escape(name)} quantity">
      <button
        class="btn btn-sm"
        type="button"
        data-bos-step="-1"
        aria-label="${quantity === 1 ? 'Remove' : 'Decrease'} ${escape(name)}"
      >
        ${icon(quantity === 1 ? 'trash3' : 'dash')}
      </button>
      <span>${quantity}</span>
      <button
        class="btn btn-sm"
        type="button"
        data-bos-step="1"
        aria-label="Increase ${escape(name)}"
        ${available ? '' : ' disabled'}
      >
        ${icon('plus')}
      </button>
    </div>
    <strong>${bosMoney(price * quantity)}</strong>
  </div>
</li>`;
}

function dialogs() {
    return [
        modal('bos-scan', 'Enter barcode', `<form class="ah-stack" data-bos-form="scan">
  ${field('Barcode or SKU', 'code', 'text', 'required autocomplete="off" maxlength="40" placeholder="For example, 200001 or CF-101"')}
  ${formStatus}${submit('Add to order')}
</form>`),
        modal('bos-customer', 'Add customer', `<form class="ah-stack" data-bos-form="customer">
  ${field('Name', 'name', 'text', 'required maxlength="80" autocomplete="name"')}
  ${field('Email', 'email', 'email', 'maxlength="120" autocomplete="email"')}
  ${field('Phone', 'phone', 'tel', 'maxlength="30" autocomplete="tel"')}
  ${formStatus}${submit('Save customer')}
</form>`),
        modal('bos-adjustment', 'Order adjustment', `<form class="ah-stack" data-bos-form="adjustment">
  ${field('Discount (%)', 'discount', 'number', 'required min="0" max="100" step="0.01"')}
  ${field('Tax (%)', 'tax', 'number', 'required min="0" max="100" step="0.01"')}
  ${formStatus}${submit('Apply adjustments')}
</form>`),
        modal('bos-held', 'Held orders', '<div class="ah-stack" data-bos-held-list></div>'),
        modal('bos-payment', 'Checkout', `<form class="ah-stack" data-bos-form="payment">
  <div class="ah-bos-payment-total"><span>Amount due</span><strong data-bos-payment-total></strong></div>
  <fieldset>
    <legend class="fs-6">Payment method</legend>
    <div class="ah-bos-methods">
      <input type="radio" class="btn-check" name="payment" id="bos-cash" value="Cash" checked /><label
        class="btn btn-outline-secondary"
        for="bos-cash"
        >${icon('cash')} Cash</label
      >
      <input type="radio" class="btn-check" name="payment" id="bos-card" value="Card" /><label
        class="btn btn-outline-secondary"
        for="bos-card"
        >${icon('credit-card')} Card</label
      >
    </div>
  </fieldset>
  <div data-bos-cash-fields>
    ${field('Cash received (USD)', 'tender', 'number', 'required min="0" max="1000000" step="0.01" inputmode="decimal"')}
    <div class="ah-bos-payment-total mt-2"><span>Change</span><output data-bos-change>$0.00</output></div>
  </div>
  <p class="ah-bos-muted mb-0" data-bos-card-note hidden>Card payment is simulated for this demo.</p>
  ${formStatus}${submit('Complete sale')}
</form>`),
        modal('bos-sales', 'Sales history', '<div class="ah-stack" data-bos-sales-list></div>'),
        modal('bos-calculator', 'Calculator', `<form class="ah-stack" data-bos-form="calculator">
  <div class="ah-bos-calculation">
    ${field('First number', 'first', 'number', 'required step="any" inputmode="decimal"')}
    <label class="ah-field"
      ><span>Operation</span
      ><select name="operator" class="form-select">
        <option value="+">+</option>
        <option value="-">−</option>
        <option value="*">×</option>
        <option value="/">÷</option>
      </select></label
    >
    ${field('Second number', 'second', 'number', 'required step="any" inputmode="decimal"')}
  </div>
  <p class="ah-bos-payment-total mb-0"><span>Result</span><output data-bos-calculation>—</output></p>
  ${submit('Calculate')}
</form>`),
        modal('bos-confirm', 'Confirm action', `<form class="ah-stack" data-bos-form="confirm">
  <p class="mb-0" data-bos-confirm-copy></p>
  ${formStatus}${submit('Confirm')}
</form>`)
    ].join('');
}

export function bosWorkspace() {
    return `<div class="ah-bos" data-bos>
  <header class="ah-bos-header">
    <div class="ah-bos-heading">
      <span class="ah-bos-emblem">${icon('shop-window')}</span>
      <div>
        <h1>POS</h1>
        <p>Point of sale</p>
      </div>
    </div>
    <div class="ah-bos-product-search">
      ${search('Search products', 'Product or SKU', 'data-bos-search')}
      ${trigger('Scan', 'upc-scan', 'scan', 'data-bos-needs-order')}
    </div>
    <div class="ah-bos-header-tools">
      <span class="ah-bos-mode" title="Transactions are stored in this browser"
        >${icon('database')} Demo register</span
      >
      ${button('Close shift', 'power', 'data-bos-shift')}
      <button
        class="btn btn-outline-secondary ah-bos-icon-button ah-bos-fullscreen"
        type="button"
        data-bos-fullscreen
        aria-label="Enter fullscreen"
        title="Enter fullscreen"
      >
        ${icon('arrows-fullscreen')}
      </button>
    </div>
  </header>
  <div class="ah-bos-body">
    <section class="ah-bos-catalog" aria-labelledby="bos-catalog-heading">
      <div class="ah-bos-order-bar">
        <div class="ah-bos-tabs" role="group" aria-label="Open orders" data-bos-orders></div>
        <div class="ah-bos-order-tools">
          ${trigger('Held', 'pause-circle', 'held', 'data-bos-held-button')}
          <button type="button" class="btn btn-primary" data-bos-new>${icon('plus-lg')} New order</button>
        </div>
      </div>
      <div class="ah-bos-catalog-heading">
        <div>
          <h2 id="bos-catalog-heading">Product catalog</h2>
          <p class="ah-bos-muted" data-bos-product-count></p>
        </div>
        <div class="ah-bos-order-tools">
          ${trigger('Sales history', 'receipt', 'sales')}
          <a href="#bos-cart" class="btn btn-outline-secondary ah-bos-mobile-cart"
            >${icon('basket2')} <span data-bos-cart-link>Cart</span></a
          >
        </div>
      </div>
      <div role="group" aria-label="Product categories" class="ah-bos-categories" data-bos-categories></div>
      <div class="ah-bos-catalog-scroll" data-bos-catalog-scroll>
        <div class="ah-bos-products" data-bos-products></div>
        <p class="ah-bos-catalog-empty ah-bos-muted" data-bos-catalog-empty hidden>
          No products match your search.
        </p>
      </div>
      <nav class="ah-bos-pagination" aria-label="Catalog pages">
        <span data-bos-page></span>
        <div>
          ${button('Previous', 'chevron-left', 'data-bos-page-step="-1"')}${button('Next', 'chevron-right', 'data-bos-page-step="1"')}
        </div>
      </nav>
    </section>
    <section id="bos-cart" tabindex="-1" class="ah-bos-cart" aria-labelledby="bos-cart-heading">
      <header class="ah-bos-cart-header">
        <div>
          <h2 id="bos-cart-heading">Current order</h2>
          <p class="ah-bos-muted mb-0" data-bos-order-number></p>
        </div>
        <span class="ah-bos-cart-count" data-bos-cart-count></span>
      </header>
      <div class="ah-bos-customer">
        <div class="ah-bos-customer-tools" data-bos-customer-tools>
          ${search('Find customer by name, email or phone', 'Find customer', 'data-bos-customer-search aria-controls="bos-customer-results"')}
          <button
            type="button"
            class="btn btn-outline-secondary ah-bos-icon-button"
            data-bs-toggle="modal"
            data-bs-target="#bos-customer"
            aria-label="Add customer"
            title="Add customer"
          >
            ${icon('person-plus')}
          </button>
        </div>
        <div id="bos-customer-results" class="ah-bos-customer-results" data-bos-customer-results hidden></div>
        <div class="ah-bos-selected-customer" data-bos-customer-selected hidden></div>
      </div>
      <ul class="ah-bos-cart-lines" data-bos-lines aria-label="Items in order" hidden></ul>
      <div class="ah-bos-empty" data-bos-cart-empty>
        ${icon('basket2')}
        <p>No items in this order.</p>
      </div>
      <div class="ah-bos-cart-bottom">
        <div class="ah-bos-adjustments">
          ${trigger('Discount', 'percent', 'adjustment', 'data-bos-needs-items')}
          ${trigger('Tax', 'plus-circle', 'adjustment', 'data-bos-needs-items')}
        </div>
        <dl class="ah-bos-totals mb-0">
          <div>
            <dt>Subtotal</dt>
            <dd data-bos-subtotal></dd>
          </div>
          <div data-bos-discount-row hidden>
            <dt>Discount</dt>
            <dd data-bos-discount></dd>
          </div>
          <div>
            <dt>Tax</dt>
            <dd data-bos-tax></dd>
          </div>
          <div class="ah-bos-grand-total">
            <dt>Total <small>USD</small></dt>
            <dd data-bos-total></dd>
          </div>
        </dl>
        <div class="ah-bos-actions">
          ${button('Clear', 'trash3', 'data-bos-clear data-bos-needs-items')}
          ${button('Hold', 'pause-circle', 'data-bos-hold data-bos-needs-items')}
          <button
            type="button"
            class="btn btn-outline-secondary ah-bos-icon-button"
            data-bs-toggle="modal"
            data-bs-target="#bos-calculator"
            aria-label="Calculator"
            title="Calculator"
          >
            ${icon('calculator')}
          </button>
        </div>
        ${trigger('Checkout', 'credit-card', 'payment', 'data-bos-needs-items', 'btn-primary ah-bos-checkout')}
      </div>
    </section>
  </div>
  <p class="ah-bos-status" data-bos-status role="status"></p>
  ${dialogs()}
</div>`;
}
