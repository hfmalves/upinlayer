import { OverlayScrollbars } from 'overlayscrollbars';
import Sortable, { Swap } from 'sortablejs';
import noUiSlider from 'nouislider';
import 'nouislider/dist/nouislider.min.css';
import { $, $$, handle } from './dom.js';
import { initBonusAlerts } from './bonus-alerts.js';
import { brandName } from '../brand.mjs';

const root = $('[data-bonus-ui]');
const quiet = matchMedia('(prefers-reduced-motion: reduce)').matches;
const scoreLabels = ['Needs work', 'Fair', 'Good', 'Very good', 'Excellent'];
const emojis = ['😟', '😕', '🙂', '😊', '🤩'];

function sortOptions(demo) {
    for (const list of $$('[data-bonus-sort]', demo)) {
        const rows = Array.from(list.children);
        rows.forEach((row, i) => {
            const up = $(':scope > .ah-bonus-sort-line [data-bonus-move="-1"]', row);
            const down = $(':scope > .ah-bonus-sort-line [data-bonus-move="1"]', row);
            if (!up || !down) return;
            up.disabled = i === 0;
            down.disabled = i === rows.length - 1;
        });
    }
}

function sortStatus(demo, row) {
    sortOptions(demo);
    if (row) {
        const index = Array.from(row.parentElement.children).indexOf(row) + 1;
        const label = $(':scope > .ah-bonus-sort-line [data-bonus-sort-label]',row).textContent;
        $('[data-bonus-sort-status]', demo).textContent = `${label} moved to position ${index}.`;
    }
}

if ($('[data-bonus-sort="swap"]', root)) Sortable.mount(new Swap());
for (const list of $$('[data-bonus-sort]', root)) {
    const mode = list.dataset.bonusSort;
    const demo = list.closest('[data-bonus-sort-demo]');
    new Sortable(list, {
        draggable: '.ah-bonus-sort-item:not(.is-locked)', handle: '.ah-bonus-drag',
        disabled: mode === 'disabled', animation: quiet ? 0 : 145,
        ...(mode === 'nested' || mode === 'shared' ? { group:`bonus-${mode}` } : {}),
        ...(mode === 'swap' ? { swap:true, swapClass:'ah-bonus-swap-target' } : {}),
        onMove:event => !event.dragged.contains(event.to),
        onEnd:event => sortStatus(demo, event.item)
    });
    sortOptions(demo);
}
handle(root, 'click', '[data-bonus-move], [data-bonus-transfer]', button => {
    const demo = button.closest('[data-bonus-sort-demo]');
    const row = button.closest('.ah-bonus-sort-item');
    if (button.hasAttribute('data-bonus-transfer')) {
        $$('[data-bonus-sort="shared"]',demo).find(list => list !== row.parentElement)?.append(row);
    } else {
        const up = button.dataset.bonusMove === '-1';
        const target = up ? row.previousElementSibling : row.nextElementSibling;
        if (!target) return;
        up ? target.before(row) : target.after(row);
    }
    sortStatus(demo,row);
    (button.disabled ? $('[data-bonus-move]:enabled', row) : button)?.focus();
});
handle(root,'click','[data-bonus-shuffle]',button => {
    const demo = button.closest('[data-bonus-sort-demo]');
    const list = $('[data-bonus-sort]',demo);
    const rows = Array.from(list.children);
    for (let i = rows.length - 1; i > 0; i--) {
        const next = Math.floor(Math.random() * (i + 1));
        [rows[i],rows[next]] = [rows[next],rows[i]];
    }
    list.append(...rows);
    sortOptions(demo);
    $('[data-bonus-sort-status]',demo).textContent = 'List shuffled.';
});

for (const region of $$('[data-bonus-scroll]', root)) {
    const axes = region.dataset.bonusScroll;
    OverlayScrollbars(region, {
        overflow: { x: axes === 'y' ? 'hidden' : 'scroll', y: axes === 'x' ? 'hidden' : 'scroll' },
        scrollbars: { theme:'os-theme-ah-app', autoHide:'never' }
    });
}

function runBlock(trigger) {
    const demo = trigger.closest('[data-bonus-block]');
    const content = $('[data-bonus-block-content]', demo);
    if (content.inert) return;
    const overlay = $('[data-bonus-block-overlay]', demo);
    const output = $('[data-bonus-block-status]', demo);
    content.inert = true;
    content.setAttribute('aria-busy', 'true');
    overlay.hidden = false;
    output.textContent = '';
    setTimeout(() => {
        content.inert = false;
        content.removeAttribute('aria-busy');
        overlay.hidden = true;
        output.textContent = demo.dataset.bonusBlock === 'form' ? 'Sample report saved.' : 'Sample results refreshed.';
        if (document.activeElement === document.body) trigger.focus();
    }, 900);
}
handle(root,'click','[data-bonus-block-run]',runBlock);
handle(root,'submit','[data-bonus-block-form]',(form,event) => {
    event.preventDefault();
    runBlock($('[type="submit"]',form));
});

const toastMessages = {
    message:['New message','Nora shared the weekly report.'], file:['File ready','The sample export is ready.'],
    live:['Live update','The order summary has been refreshed.'], success:['Success','Sample report saved.'],
    danger:['Error','A sample file failed validation.'], warning:['Warning','Review the remaining exceptions.'],
    info:['Information','The next refresh is scheduled for 09:30.'], translucent:['Activity','The latest access review has finished.'],
    default:[brandName,'Your local example is ready.'], action:['Report available','Open the report explorer for more detail.']
};
function showToast(mode, position) {
    let region = $(`[data-bonus-toast-region="${position}"]`);
    if (!region) {
        region = document.createElement('div');
        region.className = 'ah-bonus-toast-region toast-container';
        region.dataset.bonusToastRegion = position;
        region.setAttribute('aria-live', 'polite');
        document.body.append(region);
    }
    const [title, detail] = toastMessages[mode] || ['Toast placement', `This notification is shown at ${position.replace('-', ' ')}.`];
    const element = document.createElement('div');
    element.className = 'toast ah-bonus-toast';
    element.dataset.tone = mode;
    element.setAttribute('role','status');
    element.innerHTML = '<div class="toast-header"><strong class="me-auto"></strong><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close notification"></button></div><div class="toast-body"></div>';
    $('strong', element).textContent = title;
    const body = $('.toast-body', element);
    body.textContent = detail;
    if (mode === 'action') {
        const link = document.createElement('a');
        link.href = 'dashboard-reports.html';
        link.className = 'btn btn-outline-primary btn-sm d-block mt-2';
        link.textContent = 'Open report';
        body.append(link);
    }
    region.append(element);
    element.addEventListener('hidden.bs.toast', () => {
        element.remove();
        if (!region.children.length) region.remove();
    }, {once:true});
    new window.bootstrap.Toast(element,{ autohide:mode !== 'action', delay:4500 }).show();
}
handle(root,'click','[data-bonus-toast]',button => {
    const mode = button.dataset.bonusToast;
    const position = button.dataset.bonusPosition || 'bottom-end';
    for (const message of mode === 'stack' ? ['message','file','success'] : [mode]) showToast(message,position);
});

function renderRating(fieldset, score) {
    const glyph = fieldset.dataset.bonusRating;
    const outlined = fieldset.classList.contains('is-stroke');
    for (const star of $$('[data-star]',fieldset)) {
        const n = Number(star.dataset.star);
        const state = outlined ? '' : score >= n ? '-fill' : score === n - .5 ? '-half' : '';
        $('i',star).className = `bi bi-${glyph}${state}`;
        star.classList.toggle('is-selected', score > n - 1);
    }
    const output = $('[data-bonus-rating-output]',fieldset);
    const message = fieldset.hasAttribute('data-bonus-rating-messages') && score ? ` · ${scoreLabels[Math.ceil(score)-1]}` : '';
    output.textContent = score ? `${score} / 5${message}` : `Choose a score from ${$('input',fieldset).value} to 5.`;
    const reset = $('[data-bonus-rating-reset]',fieldset);
    if (reset) reset.disabled = !score;
}
for (const fieldset of $$('[data-bonus-rating]',root)) {
    const current = $('input:checked',fieldset);
    if (current) renderRating(fieldset, Number(current.value));
}
handle(root,'change','[data-bonus-rating] input',input => renderRating(input.closest('[data-bonus-rating]'),Number(input.value)));
handle(root,'click','[data-bonus-rating-reset]',button => {
    const fieldset = button.closest('[data-bonus-rating]');
    for (const input of $$('input',fieldset)) input.checked = false;
    renderRating(fieldset, 0);
    $('input',fieldset).focus();
});
handle(root,'input','[data-bonus-rating-range]',input => {
    const prefix = input.dataset.bonusRatingRange === 'emoji' ? emojis[Number(input.value)-1] + ' ' : '';
    $('[data-bonus-rating-range-output]',input.parentElement).textContent = `${prefix}${input.value} / 5`;
});
handle(root,'submit','[data-bonus-review]',(form,event) => {
    event.preventDefault();
    const review = new FormData(form);
    const text = review.get('review').trim();
    const status = $('[data-bonus-review-status]',form);
    if (!text) {
        status.textContent = 'Enter a review before submitting.';
        $('textarea',form).focus();
        return;
    }
    const item = document.createElement('li');
    const wrapper = document.createElement('div');
    const heading = document.createElement('strong');
    const paragraph = document.createElement('p');
    heading.textContent = `You · ${review.get('bonus-review-score')} / 5`;
    paragraph.textContent = text;
    wrapper.append(heading,paragraph);
    item.append(wrapper);
    $('[data-bonus-review-list]',form).prepend(item);
    form.reset();
    renderRating($('[data-bonus-rating]',form),0);
    status.textContent = 'Sample review added.';
});

handle(root,'click','[data-bonus-page]',button => {
    const demo = button.closest('[data-bonus-pager]');
    const index = Number(demo.dataset.page);
    const value = button.dataset.bonusPage;
    const panels = $$('[data-bonus-page-content]',demo);
    const page = value === 'prev' ? index-1 : value === 'next' ? index+1 : Number(value);
    if (page < 1 || page > panels.length) return;
    demo.dataset.page = String(page);
    for (const panel of panels) panel.hidden = Number(panel.dataset.bonusPageContent) !== page;
    for (const control of $$('[data-bonus-page]',demo)) {
        const key = control.dataset.bonusPage;
        const current = Number(key) === page;
        control.disabled = (key === 'prev' && page === 1) || (key === 'next' && page === panels.length);
        control.parentElement.classList.toggle('disabled',control.disabled);
        control.parentElement.classList.toggle('active',current);
        if (current) control.setAttribute('aria-current','page');
        else control.removeAttribute('aria-current');
    }
    $('[data-bonus-page-status]',demo).textContent = `Page ${page} of ${panels.length}`;
    if (button.disabled) $(`[data-bonus-page="${page}"]`,demo).focus();
});

function mountRange(demo) {
    const config = JSON.parse(demo.dataset.bonusRange);
    const node = $('[data-bonus-slider]', demo);
    const number = new Intl.NumberFormat('en-US', { maximumFractionDigits:2 });
    const format = amount => config.labels?.[Math.round(amount)] ?? (config.prefix || '') + number.format(amount) + (config.suffix || '');
    const initial = node.noUiSlider?.get(true) ?? config.start;
    node.noUiSlider?.destroy();
    const slider = noUiSlider.create(node,{
        start:initial, connect:initial.length > 1 ? true : 'lower',
        range:{ min:config.min,max:config.max }, step:config.step || 1, direction:document.documentElement.dir,
        ariaFormat:{ to:format },
        handleAttributes:config.start.length === 1 ? [{ 'aria-label':'Value' }] : [{ 'aria-label':'Minimum value' },{ 'aria-label':'Maximum value' }],
        ...(config.pips ? { pips:{ mode:'positions', values:[0,25,50,75,100], format:{to:format} } } : {})
    });
    if (config.disabled) slider.disable();
    slider.on('update', (_value,_handle,values) => { $('[data-bonus-range-value]',demo).textContent = values.map(format).join(' to '); });
}
const sliders = $$('[data-bonus-range]',root);
for (const demo of sliders) mountRange(demo);
let direction = document.documentElement.dir;
if (sliders.length) document.addEventListener('ah:appearance', () => {
    if (direction === document.documentElement.dir) return;
    direction = document.documentElement.dir;
    sliders.forEach(mountRange);
});
handle(root,'click','[data-bonus-set-range]',button => {
    const demo = button.closest('[data-bonus-range]');
    const slider = $('[data-bonus-slider]', demo).noUiSlider;
    if (button.dataset.bonusSetRange) slider.set(button.dataset.bonusSetRange.split(',').map(Number));
    else slider.set(JSON.parse(demo.dataset.bonusRange).start);
});

function tourState(tour, index, focus = false) {
    const tiles = $$('[data-bonus-tour-target]',tour);
    const panel = $('[data-bonus-tour-panel]',tour);
    const intro = $('[data-bonus-tour-intro]',tour);
    const start = $('button',intro);
    const next = $('[data-bonus-tour-action="next"]',tour);
    const active = index >= 0 && index < tiles.length;
    tour.dataset.index = active ? String(index) : '-1';
    intro.hidden = active;
    panel.hidden = !active;
    tiles.forEach((tile,i) => tile.classList.toggle('is-tour-target',active && i === index));
    if (active) {
        $('[data-bonus-tour-action="back"]',tour).disabled = index === 0;
        next.textContent = index === tiles.length - 1 ? 'Finish' : 'Next';
        $('[data-bonus-tour-status]',tour).textContent = `Step ${index+1} of ${tiles.length}. ${$('strong',tiles[index]).textContent}. ${$('small',tiles[index]).textContent}`;
    }
    if (focus) (active ? next : start).focus();
}
handle(root,'click','[data-bonus-tour-action]',button => {
    const tour = button.closest('[data-bonus-tour]');
    const action = button.dataset.bonusTourAction;
    const index = Number(tour.dataset.index || '-1');
    tourState(tour,{ start:0, back:index-1, next:index+1, exit:-1 }[action],true);
});
handle(root,'keydown','[data-bonus-tour]',(tour,event) => {
    if (event.key === 'Escape' && Number(tour.dataset.index) >= 0) tourState(tour,-1,true);
});
handle(root,'input','[data-bonus-motion-select]',select => {
    $('.modal', select.closest('[data-bonus-motion]')).dataset.bonusAnimation = select.value;
});
handle(root,'click','[data-bonus-timeline-run]',button => {
    const timeline = $('.ah-bonus-timeline',button.closest('[data-bonus-timeline]'));
    timeline.classList.remove('is-running');
    timeline.getBoundingClientRect();
    timeline.classList.add('is-running');
});

initBonusAlerts(root);
