import { paymentActivity, mediaForProduct, topSellers, trendingProducts } from '../data/commerce-widgets.mjs';
import { operationStatus, products } from '../data/operations.mjs';
import { avatar, badge, escape, icon, panel } from './ui.mjs';

const count = new Intl.NumberFormat('en-US');
const money = new Intl.NumberFormat('en-US',{ style:'currency', currency:'USD', minimumFractionDigits:0 }).format;

function identity(title, subtitle, media) {
    return `<span class="ah-commerce-identity"
  >${media}<span class="ah-commerce-identity-text"
    ><strong>${escape(title)}</strong>${subtitle ? `<small>${escape(subtitle)}</small>` : ''}</span
  ></span
>`;
}

function product(item, subtitle = '') {
    const { image, glyph, tone } = mediaForProduct(item.id);
    const photo = `<span
  class="ah-commerce-thumb ah-dashboard-${tone}${image ? ` ah-commerce-thumb-${image}` : ''}"
  aria-hidden="true"
  >${icon(glyph)}</span
>`;
    return identity(item.name, subtitle, photo);
}

function seller(item) {
    const initials = avatar(item.name, item.tone);
    const portrait = item.photo ? `<span
  class="ah-commerce-seller-photo ah-commerce-seller-photo-${item.photo}"
  aria-hidden="true"
  >${initials}</span
>` : initials;
    return identity(item.name, '', portrait);
}

const numeric = value => `<bdi class="ah-commerce-number">${escape(value)}</bdi>`;
const amount = value => numeric(money(value));

export const commerceRegisters = {
    stock:{
        title:'Stock report', records:products, pageSize:4, defaultSort:'', search:'SKU or product',
        columns:[['name','Product'],['stock','Qty','number'],['price','Price','number'],['status','Status']],
        row:item => [product(item, item.id), numeric(count.format(item.stock)), amount(item.price), badge(item.status, operationStatus[item.status])]
    },
    sellers:{
        title:'Best sellers', records:topSellers, pageSize:4, defaultSort:'earnings', search:'Seller or company',
        columns:[['name','Seller'],['company','Company'],['category','Category'],['earnings','Earnings','number']],
        row:item => [seller(item), `${escape(item.company)}<small class="ah-commerce-mobile-category">${escape(item.category)}</small>`, escape(item.category), amount(item.earnings)]
    },
    trending:{
        title:'Trending products', records:trendingProducts, pageSize:4, defaultSort:'units',
        columns:[['name','Product'],['category','Category'],['units','Sold','number']],
        row:item => [product(item), escape(item.category), `<span class="ah-commerce-units"
  >${numeric(count.format(item.units))}<bdi
    class="ah-commerce-trend"
    data-positive="${item.growth.startsWith('+')}"
    >${escape(item.growth)}</bdi
  ></span
>`]
    }
};

export function commerceRegisterRows(kind, records) {
    const { title, columns, row } = commerceRegisters[kind];
    if (!records.length) return `<tr>
  <td colspan="${columns.length}">
    <p class="ah-commerce-empty">${icon('search')} No results in ${escape(title.toLowerCase())}.</p>
  </td>
</tr>`;
    return records.map(item => `<tr>
  ${row(item)
    .map((value, index) => `<td${columns[index][2] ? ' class="ah-commerce-cell-number"' : ''}>${value}</td>`)
    .join('')}
</tr>`).join('');
}

function commerceSortButton(key, label, descending = false, css = '') {
    return `<button
  type="button"
  class="btn btn-sm ah-commerce-sort${css ? ' ' + css : ''}"
  data-commerce-sort="${key}"
  ${descending ? ' data-sort-direction="descending"' : ''}
  aria-label="Sort by ${escape(label.toLowerCase())}"
>
  ${escape(label)}<span class="ah-commerce-sort-icon" aria-hidden="true"
    >${icon('caret-up-fill')}${icon('caret-down-fill')}</span
  >
</button>`;
}

function commerceSortHeader([key, label, modifier], descending, kind) {
    const secondary = kind === 'sellers' && key === 'company' ? commerceSortButton('category', 'Category', false, 'ah-commerce-mobile-category') : '';
    return `<th
  scope="col"
  ${modifier ? ' class="ah-commerce-cell-number"' : ''}${descending ? ' aria-sort="descending"' : ''}
>
  ${commerceSortButton(key, label, descending)}${secondary}
</th>`;
}

function tableSearch(kind, hint) {
    return `<label class="ah-commerce-search">
  <span class="visually-hidden">Search ${escape(commerceRegisters[kind].title.toLowerCase())}</span>
  ${icon('search')}<input
    type="search"
    class="form-control form-control-sm"
    data-commerce-search
    placeholder="${escape(hint)}"
    aria-controls="commerce-${kind}-table"
  />
</label>`;
}

function pager({ title, records, pageSize }) {
    return `<div class="ah-commerce-pager" data-register-pager>
  <span data-register-count role="status">Showing 1–${pageSize} of ${records.length}</span>
  <nav class="ah-commerce-page-controls" aria-label="${escape(title)} pages">
    <button
      type="button"
      class="btn btn-outline-secondary btn-sm"
      data-register-step="-1"
      aria-label="Previous page"
      disabled
    >
      ${icon('chevron-left')}
    </button>
    <span data-register-page>Page 1 of ${Math.ceil(records.length / pageSize)}</span>
    <button
      type="button"
      class="btn btn-outline-secondary btn-sm"
      data-register-step="1"
      aria-label="Next page"
    >
      ${icon('chevron-right')}
    </button>
  </nav>
</div>`;
}

function register(kind) {
    const register = commerceRegisters[kind];
    return panel(register.title, ` <div data-commerce-register="${kind}" class="ah-commerce-register">
  <div class="table-responsive" tabindex="0" role="region" aria-label="${escape(register.title)} table">
    <table class="table table-hover align-middle ah-table" id="commerce-${kind}-table">
      <thead>
        <tr>
          ${register.columns.map((column) => commerceSortHeader(column, column[0] === register.defaultSort, kind)).join('')}
        </tr>
      </thead>
      <tbody data-commerce-rows>
        ${commerceRegisterRows(kind, register.records.slice(0, register.pageSize))}
      </tbody>
    </table>
  </div>
  ${pager(register)}
</div>`, { css:`ah-commerce-widget ah-commerce-widget-${kind}`, actions:register.search ? tableSearch(kind,register.search) : '' });
}

function payments() {
    return panel('Payment activity', `<ul class="ah-commerce-payments">
  ${paymentActivity
    .map(
      ({ method, note, icon: glyph, tone, amount }) => `
      <li class="ah-dashboard-${tone}">
        <span class="ah-commerce-payment-icon">${icon(glyph)}</span>
        <div><strong>${escape(method)}</strong><small>${escape(note)}</small></div>
        <bdi class="ah-commerce-payment-amount" data-movement="${amount < 0 ? 'out' : 'in'}">${amount < 0 ? '−' : '+'}${money(Math.abs(amount))}</bdi>
      </li>`
    )
    .join('')}
</ul>`, { css:'ah-commerce-widget ah-commerce-widget-payments' });
}

export function commerceStockWidget() {
    return register('stock');
}

export function commerceWidgets() {
    return `<div class="ah-commerce-widget-grid">
  ${register('sellers')}${payments()}${register('trending')}
</div>`;
}
