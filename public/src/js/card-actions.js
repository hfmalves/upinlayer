import Sortable from 'sortablejs';
import { $, $$, handle, lowered } from './dom.js';

const root = $('[data-action-cards]');
const dialog = $('[data-action-dialog]', root);
const recovery = $('[data-card-recovery]', root);
const undo = $('[data-card-undo]', recovery);
const restoreAll = $('[data-card-restore-all]', recovery);
const recoveryMessage = $('[data-card-recovery-message]', recovery);
const announcement = $('[data-card-announcement]', root);
const removed = [];
let expanded;

const title = card => $('[data-action-title]', card).textContent;
const announce = message => { announcement.textContent = message; };
const action = (card, name) => $(`[data-card-action="${name}"]`, card);

function buttonLabel(button, label, glyph) {
    button.title = label;
    button.setAttribute('aria-label', label);
    $('i', button).className = `bi bi-${glyph}`;
}

function showContent(card) {
    window.bootstrap.Collapse.getOrCreateInstance($('[data-card-body]', card), {toggle:false}).show();
}

const cards = new Map($$('[data-action-card]', root).map(card => {
    const body = $('[data-card-body]', card);
    const collapse = action(card, 'collapse');
    body.addEventListener('show.bs.collapse', () => buttonLabel(collapse, 'Collapse content', 'chevron-up'));
    body.addEventListener('hide.bs.collapse', () => buttonLabel(collapse, 'Show content', 'chevron-down'));
    return [card, {
        samples: JSON.parse(card.dataset.cardSamples),
        values: $$('[data-card-value]', card),
        loading: $('[data-card-loading]', body),
        body, index: 0, refreshing: false
    }];
}));

function setVisibleRows(card, predicate) {
    const rows = $$('[data-action-row]', card);
    rows.forEach(row => { row.hidden = !predicate(row); });
    $('[data-action-empty]', card).hidden = rows.some(row => !row.hidden);
}

const scope = $('[data-action-scope]', root);
const scopeCard = scope.closest('[data-action-card]');
let filterStock = () => true;
scope.addEventListener('submit', event => {
    event.preventDefault();
    const values = new FormData(scope);
    const category = values.get('category');
    const onlyLow = values.has('low');
    filterStock = row => (!category || row.dataset.actionRow === category) &&
        (!onlyLow || Number($('[data-card-value]', row).textContent) < 10);
    setVisibleRows(scopeCard, filterStock);
    showContent(scopeCard);
});

handle(root, 'input', '[data-action-search]', input => {
    const card = input.closest('[data-action-card]');
    const query = lowered(input.value);
    setVisibleRows(card, row => lowered($('span', row).textContent).includes(query));
    showContent(card);
});

handle(root, 'change', '[data-action-digest]', input => {
    const card = input.closest('[data-action-card]');
    const status = $('[data-action-digest-status]', card);
    status.textContent = input.checked ? 'Daily digest is enabled.' : 'Daily digest is disabled.';
    showContent(card);
});

function refresh(card, button) {
    const state = cards.get(card);
    if (state.refreshing) return;
    state.refreshing = true;
    state.loading.hidden = false;
    state.body.setAttribute('aria-busy', 'true');
    button.setAttribute('aria-disabled', 'true');
    window.setTimeout(() => {
        state.index = (state.index + 1) % state.samples.length;
        const sample = state.samples[state.index];
        for (const value of state.values) value.textContent = sample[value.dataset.cardValue];
        if (card === scopeCard) setVisibleRows(card, filterStock);
        state.loading.hidden = true;
        state.body.removeAttribute('aria-busy');
        button.removeAttribute('aria-disabled');
        state.refreshing = false;
        if (!card.hidden) announce(`${title(card)} updated.`);
    }, 360);
}

function expand(card, button) {
    if (dialog.open) {
        dialog.close();
        return;
    }
    if (expanded) return;
    const position = document.createComment('Action card position');
    card.before(position);
    expanded = { card, button, position };
    dialog.append(card);
    dialog.setAttribute('aria-labelledby', $('[data-action-title]', card).id);
    buttonLabel(button, 'Exit full screen', 'fullscreen-exit');
    dialog.showModal();
    showContent(card);
    button.focus();
}

dialog.addEventListener('close', () => {
    if (!expanded) return;
    const { card, button, position } = expanded;
    position.replaceWith(card);
    buttonLabel(button, 'Expand card', 'arrows-fullscreen');
    expanded = undefined;
    if (!card.hidden) button.focus();
});

function updateRecovery() {
    recovery.hidden = removed.length === 0;
    restoreAll.hidden = removed.length < 2;
    if (removed.length) {
        recoveryMessage.textContent = removed.length === 1
            ? `${title(removed[0])} removed.` : `${removed.length} cards removed.`;
    }
}

function remove(card) {
    card.hidden = true;
    removed.push(card);
    if (expanded?.card === card) dialog.close();
    updateRecovery();
    undo.focus();
}

function restore(cardsToRestore) {
    if (!cardsToRestore.length) return;
    for (const card of cardsToRestore) card.hidden = false;
    updateRecovery();
    if (!removed.length) action(cardsToRestore.at(-1), 'remove').focus();
    announce(cardsToRestore.length === 1 ? `${title(cardsToRestore[0])} restored.` : 'Cards restored.');
}

undo.addEventListener('click', () => {
    if (removed.length) restore([removed.pop()]);
});
restoreAll.addEventListener('click', () => restore(removed.splice(0)));

const handlers = { refresh, expand, remove };
handle(root, 'click', '[data-card-action]', button => {
    handlers[button.dataset.cardAction]?.(button.closest('[data-action-card]'), button);
});

const list = $('[data-action-sort]', root);
const sortedCards = () => Array.from(list.children).filter(card => !card.hidden);
const announceOrder = card => announce(`${title(card)} moved to position ${sortedCards().indexOf(card) + 1}.`);

new Sortable(list, {
    handle: '[data-action-drag]',
    draggable: '[data-action-card]:not([hidden])',
    forceFallback: true,
    fallbackTolerance: 4,
    animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150,
    ghostClass: 'ah-action-sort-ghost',
    onEnd(event) {
        if (event.oldIndex !== event.newIndex) announceOrder(event.item);
    }
});

handle(list, 'keydown', '[data-action-drag]', (button,event) => {
    const rtl = document.documentElement.dir === 'rtl';
    const offsets = {ArrowUp:-1, ArrowDown:1, ArrowLeft:rtl ? 1 : -1, ArrowRight:rtl ? -1 : 1};
    const offset = offsets[event.key];
    if (!offset) return;
    event.preventDefault();
    const card = button.closest('[data-action-card]');
    const order = sortedCards();
    const target = order[order.indexOf(card) + offset];
    if (!target) return;
    if (offset < 0) target.before(card);
    else target.after(card);
    announceOrder(card);
    button.focus({preventScroll:true});
});
