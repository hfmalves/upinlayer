import { pagination } from './apps/pagination.js';
import { $, $$, handle, lowered } from './dom.js';
import { recordsFor } from './operation-records.js';
import { commerceRegisters, commerceRegisterRows } from '../markup/dashboard-commerce-widgets.mjs';

const alphabetic = new Intl.Collator('en', { numeric:true, sensitivity:'base' });

function searchText(record) {
    return Object.values(record)
        .filter(value => typeof value === 'string' || typeof value === 'number')
        .map(lowered)
        .join(' ');
}

function compareRecords(left, right, column) {
    const first = left[column];
    const second = right[column];
    if (typeof first === 'number' && typeof second === 'number') return first - second;
    return alphabetic.compare(first, second);
}

function setupRegister(root) {
    const kind = root.dataset.commerceRegister;
    const register = commerceRegisters[kind];
    const search = $('[data-commerce-search]',root.closest('.ah-commerce-widget'));
    const rows = $('[data-commerce-rows]',root);
    const buttons = $$('[data-commerce-sort]',root);
    const headers = $$('thead th',root);
    const pager = pagination(root,render,register.pageSize);
    let column = register.defaultSort;
    let descending = Boolean(column);

    function render() {
        const records = kind === 'stock' ? recordsFor('products') : register.records;
        const needle = lowered(search?.value || '');
        const visible = records.filter(record => searchText(record).includes(needle));
        if (column) visible.sort((left,right) => compareRecords(left,right,column) * (descending ? -1 : 1));
        rows.innerHTML = commerceRegisterRows(kind,pager.slice(visible));
    }

    function updateSort() {
        const direction = descending ? 'descending' : 'ascending';
        headers.forEach(header => header.removeAttribute('aria-sort'));
        buttons.forEach(control => {
            if (control.dataset.commerceSort === column) {
                control.dataset.sortDirection = direction;
                if (control.getClientRects().length) control.closest('th').setAttribute('aria-sort',direction);
            } else delete control.dataset.sortDirection;
        });
    }

    search?.addEventListener('input',pager.reset);
    handle(root,'click','[data-commerce-sort]',button => {
        const next = button.dataset.commerceSort;
        descending = next === column ? !descending : register.columns.find(([key]) => key === next)[2] === 'number';
        column = next;
        updateSort();
        pager.reset();
    });
    if (kind === 'sellers') matchMedia('(max-width: 360px)').addEventListener('change',updateSort);
    window.addEventListener('pageshow',event => {
        if (event.persisted) render();
    });
    render();
}

export function initCommerceWidgets() {
    $$('[data-commerce-register]').forEach(setupRegister);
}
