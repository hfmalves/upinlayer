import { escape as esc, avatar, badge, icon } from '../../../../src/markup/ui.mjs';
import { selectDirectory } from './query.mjs';

const root = document.getElementById('company-users');
const config = JSON.parse(document.getElementById('user-page-config').textContent);
const labels = config.labels;
const find = name => root.querySelector(`[data-directory-${name}]`);
const fields = ['search', 'name', 'phone', 'group', 'status', 'factor', 'verified', 'created_at', 'last_login_at'];
const formatDate = value => {
    if (!value) return '—';
    const date = new Date(value.replace(' ', 'T'));
    return Number.isNaN(date.getTime())
        ? esc(value)
        : esc(new Intl.DateTimeFormat(config.locale, { dateStyle: 'short', timeStyle: 'short' }).format(date));
};
let records = [],
    page = 0,
    matches = [],
    loading = false;
const sort = { field: 'name', direction: 1 };
const identity = row =>
    `<div class="ah-app-identity">${avatar(row.name, 'blue')}<div class="text-break"><strong>${esc(row.name)}</strong><small class="d-block ah-muted">${esc(row.email)}</small></div></div>`;
const fullBadge = (label, tone) =>
    badge(label, tone).replace('class="', 'class="w-100 text-center justify-content-center ');
const state = row =>
    fullBadge(
        row.blocked ? labels.blocked_users : row.active ? labels.active : labels.inactive,
        row.blocked ? 'danger' : row.active ? 'success' : 'secondary',
    );
const factor = row =>
    fullBadge(
        row.two_factor_enabled ? labels.enabled : labels.disabled,
        row.two_factor_enabled ? 'success' : 'secondary',
    );
const verification = row =>
    fullBadge(
        row.email_verified_at ? labels.verified : labels.unverified,
        row.email_verified_at ? 'success' : 'warning',
    );
const edit = row =>
    config.canEdit
        ? `<a class="btn btn-sm btn-outline-secondary" href="${esc(config.baseUrl)}/${encodeURIComponent(row.id)}/edit" aria-label="${esc(labels.update + ': ' + row.name)}">${icon('pencil-square')} ${esc(labels.update)}</a>`
        : '';
const number = value => new Intl.NumberFormat(config.locale).format(value);
function render() {
    matches = selectDirectory(
        records,
        Object.fromEntries(fields.map(field => [field, find(field).value])),
        sort,
        config.locale,
    );
    const size = Number(find('size').value),
        pages = Math.ceil(matches.length / size);
    page = Math.max(0, Math.min(page, pages - 1));
    const visible = matches.slice(page * size, (page + 1) * size);
    find('list').innerHTML = visible.length
        ? visible
              .map(
                  row =>
                      `<tr>${[
                          identity(row),
                          esc(row.phone || '—'),
                          esc(row.group || labels.no_group),
                          state(row),
                          factor(row),
                          verification(row),
                          `<span class="text-nowrap">${formatDate(row.created_at)}</span>`,
                          `<span class="text-nowrap">${formatDate(row.last_login_at)}</span>`,
                          `<div class="d-flex justify-content-end">${edit(row)}</div>`,
                      ]
                          .map(cell => `<td class="py-2">${cell}</td>`)
                          .join('')}</tr>`,
              )
              .join('')
        : `<tr><td colspan="9" class="text-center py-3 ah-muted">${esc(records.length ? labels.no_results : labels.no_users)}</td></tr>`;
    find('count').textContent =
        `${labels.results}: ${number(matches.length)} · ${number(visible.length ? page * size + 1 : 0)}–${number(Math.min((page + 1) * size, matches.length))}`;
    find('page').textContent = `${number(page + 1)} / ${number(pages || 1)}`;
    find('prev').disabled = page === 0;
    find('next').disabled = page >= pages - 1;
    for (const heading of root.querySelectorAll('[data-sort-column]')) {
        const selected = heading.dataset.sortColumn === sort.field;
        heading.setAttribute('aria-sort', selected ? (sort.direction === 1 ? 'ascending' : 'descending') : 'none');
        heading.querySelector('i').className =
            'bi opacity-50 ' + (selected ? (sort.direction === 1 ? 'bi-sort-down' : 'bi-sort-up') : 'bi-arrow-down-up');
    }
}
async function load() {
    if (loading) return;
    loading = true;
    root.setAttribute('aria-busy', 'true');
    find('refresh').disabled = true;
    find('error').hidden = true;
    try {
        const response = await fetch(config.baseUrl + '/data', {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error(labels.load_error);
        const data = await response.json();
        if (!Array.isArray(data.data)) throw new Error(labels.load_error);
        records = data.data;
        const selected = find('group').value;
        find('group').replaceChildren(
            new Option(labels.all, ''),
            ...Array.from(new Set(records.map(row => row.group).filter(Boolean)))
                .sort((a, b) => a.localeCompare(b, config.locale))
                .map(value => new Option(value, value)),
        );
        if (Array.from(find('group').options).some(option => option.value === selected)) find('group').value = selected;
        render();
    } catch (error) {
        find('error').textContent = labels.load_error;
        find('error').hidden = false;
    } finally {
        loading = false;
        root.setAttribute('aria-busy', 'false');
        find('refresh').disabled = false;
    }
}
for (const name of [...fields, 'size'])
    find(name).addEventListener(['search', 'name', 'phone'].includes(name) ? 'input' : 'change', () => {
        page = 0;
        render();
    });
for (const button of root.querySelectorAll('[data-directory-sort]'))
    button.addEventListener('click', () => {
        const field = button.dataset.directorySort;
        sort.direction = sort.field === field ? -sort.direction : 1;
        sort.field = field;
        page = 0;
        render();
    });
find('clear').addEventListener('click', () => {
    for (const name of fields) find(name).value = '';
    page = 0;
    render();
});
find('prev').addEventListener('click', () => {
    page--;
    render();
});
find('next').addEventListener('click', () => {
    page++;
    render();
});
find('refresh').addEventListener('click', load);
find('export').addEventListener('click', () => {
    const cell = value =>
        '"' +
        String(value ?? '')
            .replace(/^[\s]*[=+@-]/, "'$&")
            .replaceAll('"', '""') +
        '"';
    const rows = [
        ['name', 'email', 'phone', 'group', 'status', 'two_factor', 'verified', 'created_at', 'last_login_at'].map(
            key => labels[key],
        ),
        ...matches.map(row => [
            row.name,
            row.email,
            row.phone,
            row.group,
            row.blocked ? labels.blocked_users : row.active ? labels.active : labels.inactive,
            row.two_factor_enabled ? labels.enabled : labels.disabled,
            row.email_verified_at ? labels.verified : labels.unverified,
            row.created_at,
            row.last_login_at,
        ]),
    ];
    const url = URL.createObjectURL(
        new Blob(['\uFEFF' + rows.map(row => row.map(cell).join(',')).join('\r\n')], {
            type: 'text/csv;charset=utf-8',
        }),
    );
    const link = document.createElement('a');
    link.href = url;
    link.download = 'users.csv';
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
});
load();
