export const escape = value => String(value).replace(/[&<>"']/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[character]);

export const icon = name => `<i class="bi bi-${name}" aria-hidden="true"></i>`;
export const money = amount => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(amount);
export const page = (file, title, group, description, render, options = {}) => ({
    file, title, group, description, render, ...options
});

export function badge(label, tone = 'secondary') {
    return `<span class="badge rounded-pill ah-tag ah-tag-${tone}">${escape(label)}</span>`;
}

export function avatar(name, tone = 'blue') {
    const letters = name.split(' ').slice(0, 2).map(part => part[0]).join('');
    return `<span class="ah-avatar ah-avatar-${tone}" aria-hidden="true"
  >${escape(letters)}</span
>`;
}

export function panel(title, content, { subtitle = '', actions = '', css = '' } = {}) {
    return `<section class="card ah-card ${css}">
  <div class="card-header ah-card-heading">
    <div>
      <h2>${title}</h2>
      ${subtitle ? `<p>${subtitle}</p>` : ''}
    </div>
    ${actions}
  </div>
  <div class="card-body">${content}</div>
</section>`;
}

export function metric(label, value, glyph, detail, tone = 'primary') {
    return `<article class="card ah-metric">
  <span class="ah-metric-icon text-bg-${tone}">${icon(glyph)}</span>
  <div>
    <div class="ah-metric-label">${label}</div>
    <div class="ah-metric-value">${value}</div>
    <p>${detail}</p>
  </div>
</article>`;
}

export function chart(name, label) {
    return `<div class="ah-chart">
  <canvas data-chart="${name}" role="img" aria-label="${escape(label)}"></canvas>
</div>`;
}

export function table(headers, rows, { id = '', caption = '' } = {}) {
    return `<div class="table-responsive">
  <table class="table table-hover align-middle ah-table" ${id ? ` id="${id}"` : ''}>
    ${caption ? `<caption>${caption}</caption>` : ''}
    <thead>
      <tr>
        ${headers.map((header) => `<th scope="col">${header}</th>`).join('')}
      </tr>
    </thead>
    <tbody>
      ${rows.map((row) => `<tr>${row.map((value) => `<td>${value}</td>`).join('')}</tr>`).join('')}
    </tbody>
  </table>
</div>`;
}

export function empty(title, explanation, action = '', glyph = 'inbox') {
    return `<div class="ah-empty">
  <span>${icon(glyph)}</span>
  <h2>${title}</h2>
  <p>${explanation}</p>
  ${action}
</div>`;
}

export function modal(id, heading, body, actions = '', { dialogClass = 'modal-dialog-centered modal-dialog-scrollable', attributes = '' } = {}) {
    return `<div
  class="modal fade"
  id="${id}"
  tabindex="-1"
  aria-labelledby="${id}-title"
  aria-hidden="true"
  ${attributes ? ' ' + attributes : ''}
>
  <div class="modal-dialog${dialogClass ? ' ' + dialogClass : ''}">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="${id}-title">${heading}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">${body}</div>
      ${actions ? `<div class="modal-footer">${actions}</div>` : ''}
    </div>
  </div>
</div>`;
}

export function resultPager(label = 'Result pages') {
    return `<div class="ah-register-pagination" data-register-pager hidden>
  <p class="mb-0 ah-muted" data-register-count aria-live="polite"></p>
  <nav aria-label="${escape(label)}" class="ah-actions">
    <button type="button" class="btn btn-sm btn-outline-secondary" data-register-step="-1">Previous</button>
    <span data-register-page></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-register-step="1">Next</button>
  </nav>
</div>`;
}

export const openModal = (id, label, glyph = 'plus-lg') =>
    `<button
  type="button"
  class="btn btn-primary"
  data-bs-toggle="modal"
  data-bs-target="#${id}"
>
  ${icon(glyph)} ${label}
</button>`;

export function field(label, name, type = 'text', attrs = '') {
    return `<label class="ah-field"
  ><span>${label}</span><input class="form-control" name="${name}" type="${type}" ${attrs}
/></label>`;
}

export function select(label, name, options, attrs = '') {
    return `<label class="ah-field"
  ><span>${label}</span
  ><select class="form-select" name="${name}" ${attrs}>
    ${options.map((option) => `<option>${escape(option)}</option>`).join('')}
  </select></label
>`;
}

export function textarea(label, name, attrs = '') {
    return `<label class="ah-field"
  ><span>${label}</span><textarea class="form-control" rows="4" name="${name}" ${attrs}></textarea>
</label>`;
}
