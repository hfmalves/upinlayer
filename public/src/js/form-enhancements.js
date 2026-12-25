import jQuery from 'jquery';
import installSelect2 from 'select2';
import 'select2/dist/css/select2.css';
import '../styles/select2.css';
import { $, $$, lowered } from './dom.js';

function formatOption(item, short = false) {
    const { color, flag, dial, locked } = item.element?.dataset ?? {};
    if (!color && !flag && locked === undefined) return item.text;

    const content = document.createElement('span');
    content.className = 'ah-select-option';
    const marker = document.createElement('span');
    marker.setAttribute('aria-hidden', 'true');
    if (color) {
        marker.className = 'ah-select-swatch';
        marker.style.backgroundColor = color;
    } else if (flag) marker.className = `fi fi-${flag}`;
    else marker.className = 'bi bi-lock';
    content.append(marker, short && dial ? dial : item.text);
    return jQuery(content);
}

function selectOptions(element) {
    const mode = element.dataset.selectMode;
    const options = {
        width: '100%',
        placeholder: element.dataset.placeholder,
        allowClear: !element.disabled && !element.hasAttribute('data-select-no-clear') && !element.querySelector('[data-locked]'),
        dropdownParent: jQuery(element.closest('.modal-body') || document.body),
        templateResult: item => formatOption(item),
        templateSelection(item, container) {
            if (item.element?.hasAttribute('data-locked')) jQuery(container).addClass('ah-select-locked');
            return formatOption(item, true);
        }
    };
    if (mode === 'tags') {
        options.tags = true;
        options.tokenSeparators = [','];
        options.createTag = ({term}) => {
            const text = term.trim();
            if (!text || text.length > 45) return null;
            const existing = optionWithValue(element, text);
            if (existing?.selected) return null;
            return {id:existing?.value ?? text, text:existing?.text ?? text};
        };
    }
    if (mode === 'shuffle') {
        const rank = new Map(Array.from(element.options, option => [option.value, Math.random()]));
        options.sorter = items => items.slice().sort((first, second) => rank.get(first.id) - rank.get(second.id));
        options.closeOnSelect = false;
    }
    if (mode === 'autocomplete') options.minimumInputLength = 1;
    return options;
}

function labelSelect(element) {
    const widget = element.nextElementSibling;
    const selection = $('.select2-selection', widget);
    const label = element.id + '-label';
    const hint = element.getAttribute('aria-describedby');
    selection.setAttribute('aria-labelledby', [label, selection.getAttribute('aria-labelledby')].filter(Boolean).join(' '));
    if (hint) selection.setAttribute('aria-describedby', hint);
    const search = $('.select2-search__field', widget);
    if (search) {
        search.setAttribute('aria-labelledby', label);
        if (hint) search.setAttribute('aria-describedby', [search.getAttribute('aria-describedby'), hint].filter(Boolean).join(' '));
        search.readOnly = element.hasAttribute('data-select-readonly');
        search.addEventListener('keydown', event => {
            if (event.key !== 'Backspace' || search.value) return;
            const last = $('.select2-selection__choice:last-child', widget);
            if (last?.classList.contains('ah-select-locked')) {
                event.preventDefault();
                event.stopPropagation();
            }
        });
    }
}

installSelect2(window,jQuery);
for (const element of $$('[data-searchable-select]')) {
    const select = jQuery(element);
    const options = selectOptions(element);
    const readOnly = element.hasAttribute('data-select-readonly');
    const hasLocked = Boolean(element.querySelector('[data-locked]'));
    let direction = '';
    if (hasLocked) select.on('select2:unselecting', event => {
        if (event.params.args.data.element?.hasAttribute('data-locked')) event.preventDefault();
    });
    if (readOnly) select.on('select2:opening', event => event.preventDefault());

    const setup = () => {
        const requested = document.documentElement.dir || 'ltr';
        if (direction === requested) return;
        if (direction) select.select2('destroy');
        direction = requested;
        select.select2({...options, dir:direction});
        labelSelect(element);
    };
    setup();
    document.addEventListener('ah:appearance',setup);
}

for (const form of $$('[data-select-example]')) {
    const output = $('[data-select-output]',form);
    form.addEventListener('submit',event => {
        event.preventDefault();
        const selected = Array.from(new FormData(form).values()).filter(Boolean);
        output.textContent = selected.length ? selected.join(' · ') : 'Choose an option first.';
    });
    form.addEventListener('reset', () => requestAnimationFrame(() => {
        jQuery($$('[data-searchable-select]',form)).trigger('change.select2');
        output.textContent = '';
    }));
}

function optionWithValue(element, value) {
    return Array.from(element.options).find(option => lowered(option.value) === lowered(value));
}

for (const form of $$('[data-select-rename]')) {
    const source = document.getElementById(form.dataset.selectRename);
    const labels = $('[data-select-rename-source]', form);
    const input = $('[data-select-value]', form);
    const output = $('[data-select-output]', form);
    const rename = $('button[type="submit"]', form);

    function refreshLabels() {
        const current = labels.value;
        const choices = Array.from(source.selectedOptions, option => new Option(option.text, option.value));
        labels.replaceChildren(...choices);
        if (choices.some(option => option.value === current)) labels.value = current;
        labels.disabled = input.disabled = rename.disabled = choices.length === 0;
        output.textContent = choices.length ? '' : 'Select a label to rename.';
    }

    jQuery(source).on('change', refreshLabels);
    labels.addEventListener('change', () => input.setCustomValidity(''));
    input.addEventListener('input', () => input.setCustomValidity(''));
    form.addEventListener('submit', event => {
        event.preventDefault();
        const value = input.value.trim();
        const current = optionWithValue(source, labels.value);
        const replacement = optionWithValue(source, value);
        if (!current) return;
        if (!value || replacement?.selected) {
            input.setCustomValidity(value ? 'A selected label already uses that name.' : 'Enter a label name.');
            input.reportValidity();
            return;
        }
        current.selected = false;
        if (replacement) replacement.selected = true;
        else {
            const option = new Option(value, value, false, true);
            option.dataset.select2Tag = 'true';
            source.add(option);
        }
        jQuery(source).trigger('change');
        input.value = '';
        output.textContent = `Renamed ${current.text} to ${value}.`;
    });
    refreshLabels();
}

for (const form of $$('[data-select-email]')) {
    const recipients = $('[data-searchable-select]', form);
    const input = $('[data-select-value]', form);
    const output = $('[data-select-output]', form);
    form.addEventListener('submit', event => {
        event.preventDefault();
        const address = input.value.trim();
        const option = optionWithValue(recipients, address);
        if (option?.selected) {
            output.textContent = 'This address is already in the recipients list.';
            return;
        }
        if (option) option.selected = true;
        else recipients.add(new Option(address, address, false, true));
        jQuery(recipients).trigger('change');
        input.value = '';
        output.textContent = 'Email address added.';
    });
}

for (const form of $$('[data-select-phone]')) {
    const select = $('[data-searchable-select]', form);
    const input = $('[data-select-value]', form);
    const output = $('[data-select-output]', form);
    jQuery(select).on('change', () => {
        input.setCustomValidity('');
        output.textContent = '';
    });
    input.addEventListener('input', () => {
        input.setCustomValidity('');
        output.textContent = '';
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const dial = select.selectedOptions[0]?.dataset.dial;
        const digits = input.value.replace(/[\s().-]/g, '');
        if (!dial || !/^\d{4,}$/.test(digits) || digits.length + dial.length - 1 > 15) {
            input.setCustomValidity('Enter the national number after the selected dial code.');
            input.reportValidity();
            return;
        }
        output.dir = 'ltr';
        output.textContent = `${dial} ${digits}`;
    });
}

for (const button of $$('[data-select-open]')) {
    button.addEventListener('click', () => jQuery(document.getElementById(button.dataset.selectOpen)).select2('open'));
}
