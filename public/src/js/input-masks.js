import IMask from 'imask';
import { $, $$ } from './dom.js';

function dateMask(separator) {
    return {
        mask: Date,
        pattern: `d{${separator}}m{${separator}}Y`,
        format: date => [date.getDate(), date.getMonth() + 1, date.getFullYear()]
            .map(part => String(part).padStart(2, '0')).join(separator),
        parse: value => {
            const [day, month, year] = value.split(separator).map(Number);
            return new Date(year, month - 1, day);
        }
    };
}

const range = (from, to) => ({mask: IMask.MaskedRange, from, to});
const clockBlocks = {H: range(0, 23), M: range(0, 59), S: range(0, 59)};
const amount = {
    mask: Number,
    scale: 2,
    min: 0,
    radix: '.',
    thousandsSeparator: ',',
    padFractionalZeros: true
};
const patterns = {
    phone: {mask: '+{20} 000 000 0000'},
    reference: {mask: '{AH-}0000'},
    date: dateMask('/'),
    'calendar-date': dateMask('-'),
    'month-year': {mask: 'm-Y', blocks: {m: range(1, 12), Y: range(1900, 9999)}},
    'hours-minutes': {mask: 'H:M', blocks: clockBlocks},
    'hours-seconds': {mask: 'H:M:S', blocks: clockBlocks},
    currency: amount,
    euro: {mask: 'amount €', blocks: {amount}, eager: 'append'},
    'us-phone': {mask: '(000) 000-0000'},
    'card-number': {mask: '0000 0000 0000 0000'},
    ipv4: {mask: /^(?:[0-9]{1,3}\.){0,3}[0-9]{0,3}$/},
    'prefixed-code': {mask: '{REF-}0000-0000-0000'},
    'dotted-code': {mask: '000·000·000'},
    'mixed-code': {mask: '000.000.000-00'},
    'segment-code': {mask: '000 | 000 | aaa | 000', prepareChar: character => character.toUpperCase()}
};

function normalizeDigits(value) {
    const digits = '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹';
    return value.replace(/[٠-٩۰-۹]/g, digit => String(digits.indexOf(digit) % 10)).replaceAll('٫', '.');
}

function formatError(input, mask) {
    if (!mask.value) return '';
    if (input.dataset.inputMask === 'ipv4') {
        const octets = mask.value.split('.');
        return octets.length === 4 && octets.every(octet => octet && Number(octet) <= 255)
            ? '' : 'Enter four numbers from 0 to 255 separated by dots.';
    }
    return mask.masked.isComplete ? '' : 'Complete the format shown in this field.';
}

const emptyMessage = 'Enter one or more values.';

for (const form of $$('[data-mask-example]')) {
    const summary = $('[data-mask-summary]', form);
    const output = summary || $('[data-mask-output]', form);
    const fields = $$('[data-input-mask]', form).map(input => {
        const mask = IMask(input, {...patterns[input.dataset.inputMask], prepare: normalizeDigits});
        mask.on('accept', () => {
            input.setCustomValidity('');
            if (summary) summary.textContent = '';
        });
        return {input, mask};
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        for (const {input, mask} of fields) input.setCustomValidity(formatError(input, mask));
        if (!form.reportValidity()) return;

        const values = fields.filter(({mask}) => mask.value).map(({mask}) => mask.value);
        if (!values.length) output.textContent = emptyMessage;
        else if (summary) output.textContent = values.length === 1 ? '1 format checked.' : `${values.length} formats checked.`;
        else output.textContent = values.join(' · ');
    });

    $('[data-mask-fill]', form)?.addEventListener('click', () => {
        for (const {input, mask} of fields) {
            mask.value = input.dataset.maskSample;
            input.setCustomValidity('');
        }
        output.textContent = 'Sample values loaded.';
    });

    form.addEventListener('reset', () => requestAnimationFrame(() => {
        for (const {input, mask} of fields) {
            mask.value = input.defaultValue;
            input.setCustomValidity('');
        }
        output.textContent = emptyMessage;
    }));
}
