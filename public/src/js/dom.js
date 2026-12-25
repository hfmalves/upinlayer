import { brandName } from '../brand.mjs';

export const $ = (selector, scope = document) => scope.querySelector(selector);
export const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
export const formValues = form => Object.fromEntries(new FormData(form));
export const lowered = value => String(value).trim().toLowerCase();
export const uid = () => globalThis.crypto?.randomUUID?.() || Date.now().toString(36) + Math.random().toString(36).slice(2);
export const localDate = (date = new Date()) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return year + '-' + month + '-' + day;
};

const memory = new Map();
export function read(key, fallback) {
    const name = 'ah-admin:' + key;
    try { return JSON.parse(localStorage.getItem(name)) ?? memory.get(name) ?? structuredClone(fallback); }
    catch { return memory.get(name) ?? structuredClone(fallback); }
}

export function write(key, data) {
    const name = 'ah-admin:' + key;
    memory.set(name, data);
    try { localStorage.setItem(name, JSON.stringify(data)); } catch { /* keep the current page usable */ }
}

export function handle(root, type, selector, callback) {
    root.addEventListener(type, event => {
        const target = event.target instanceof Element && event.target.closest(selector);
        if (target && root.contains(target)) callback(target, event);
    });
}

export function notice(message, severity = 'success') {
    const container = $('#app-toasts');
    if (!container) return;
    const element = document.createElement('div');
    element.className = 'toast';
    element.innerHTML = '<div class="toast-header"><strong class="me-auto"></strong><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button></div><div class="toast-body"></div>';
    $('strong', element).textContent = severity === 'danger' ? 'Action needed' : brandName;
    $('.toast-body', element).textContent = message;
    container.append(element);
    element.addEventListener('hidden.bs.toast', () => element.remove(), { once: true });
    new window.bootstrap.Toast(element, { delay: 2800 }).show();
}

export function status(scope, message, severity = '', selector = '[data-app-status]') {
    const element = $(selector, scope);
    if (!element) return;
    element.textContent = message;
    element.classList.toggle('text-danger', severity === 'danger');
    element.classList.toggle('text-success', severity === 'success');
}

export function hideModal(element) {
    const modal = element.closest('.modal');
    const instance = modal && window.bootstrap.Modal.getInstance(modal);
    if (!instance) return;
    const afterOpening = () => instance.hide();
    modal.addEventListener('shown.bs.modal', afterOpening, { once:true });
    modal.addEventListener('hidden.bs.modal', () => modal.removeEventListener('shown.bs.modal', afterOpening), { once:true });
    instance.hide();
}
