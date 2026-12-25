import AirDatepicker from 'air-datepicker';
import { createPopper } from '@popperjs/core';
import en from 'air-datepicker/locale/en';
import ar from 'air-datepicker/locale/ar';
import 'air-datepicker/air-datepicker.css';
import '../styles/date-time-picker.css';
import { $, $$ } from './dom.js';

function localDay(offset = 0, hours = 0, minutes = 0) {
    const now = new Date();
    return new Date(now.getFullYear(), now.getMonth(), now.getDate() + offset, hours, minutes);
}

const arabicLocale = {
    ...ar,
    firstDay: 6,
    daysMin: ['أح', 'إث', 'ثل', 'أر', 'خم', 'جم', 'سب']
};
const dateOptions = {
    date: {buttons: ['today', 'clear']},
    range: {range: true, dynamicRange: false, multipleDatesSeparator: ' – '},
    multiple: {multipleDates: 3, autoClose: false, multipleDatesSeparator: ', '},
    month: {view: 'months', minView: 'months', dateFormat: 'MMMM yyyy'},
    year: {view: 'years', minView: 'years', dateFormat: 'yyyy'},
    window: {minDate: localDay(), maxDate: localDay(14)},
    weekdays: {
        onRenderCell({date, cellType}) {
            if (cellType === 'day' && [0, 6].includes(date.getDay())) {
                return {disabled: true, attrs: {'aria-disabled': 'true'}};
            }
        }
    },
    arabic: {locale: arabicLocale, dateFormat: 'dd MMMM yyyy'}
};
const timeOptions = {
    'time-24': {start: [13, 30]},
    'time-12': {start: [9, 15], timeFormat: 'h:mm AA'},
    'office-hours': {start: [10, 30], minHours: 9, maxHours: 16, maxMinutes: 45, minutesStep: 15}
};
const calendarOptions = {
    classes: 'ah-air-picker',
    locale: en,
    dateFormat: 'dd MMM yyyy',
    fixedHeight: true,
    navTitles: {days: 'MMMM yyyy'}
};
const clockOptions = {timepicker: true, timeFormat: 'HH:mm', maxHours: 23};

function labelSliders(picker) {
    for (const slider of $$('input[type="range"]', picker.$datepicker)) {
        const label = slider.name === 'hours' ? 'Hours' : 'Minutes';
        slider.setAttribute('aria-label', label);
        slider.parentElement.dataset.timeUnit = label;
    }
}

function popupFor(input, options) {
    let popper;
    const picker = new AirDatepicker(input, {
        ...calendarOptions,
        autoClose: true,
        buttons: ['clear'],
        ...options,
        position({$datepicker, $target, done}) {
            popper?.destroy();
            popper = createPopper($target, $datepicker, {
                placement: getComputedStyle($target).direction === 'rtl' ? 'bottom-end' : 'bottom-start',
                modifiers: [
                    {name: 'offset', options: {offset: [0, 8]}},
                    {name: 'flip', options: {padding: 12}},
                    {name: 'preventOverflow', options: {padding: 12}}
                ]
            });
            return () => {
                popper.destroy();
                popper = undefined;
                done();
            };
        },
        onShow(isComplete) {
            if (!isComplete) {
                input.setAttribute('aria-expanded', 'true');
                input.setAttribute('aria-controls', picker.$datepicker.id);
            }
        },
        onHide(isComplete) {
            if (!isComplete) {
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-controls');
            }
        }
    });
    const popup = picker.$datepicker;
    popup.id = input.id + '-calendar';
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-label', input.labels[0].textContent.trim());
    if (input.closest('[lang="ar"]')) {
        popup.lang = 'ar';
        popup.dir = 'rtl';
    }
    input.addEventListener('click', () => {
        if (!picker.visible) picker.show();
    });
}

for (const element of $$('[data-date-time-picker]')) {
    const example = element.dataset.dateTimePicker;
    if (example === 'appointment') {
        const picker = new AirDatepicker(element, {
            ...calendarOptions,
            ...clockOptions,
            inline: true,
            selectedDates: [localDay(0, 9, 30)],
            dateTimeSeparator: ' · ',
            buttons: ['today', 'clear']
        });
        labelSliders(picker);
    } else if (Object.hasOwn(timeOptions, example)) {
        const {start, ...options} = timeOptions[example];
        const initialTime = () => localDay(0, ...start);
        const picker = new AirDatepicker(element, {
            ...calendarOptions,
            ...clockOptions,
            onlyTimepicker: true,
            ...options,
            selectedDates: [initialTime()]
        });
        labelSliders(picker);
        $('[data-picker-reset]', element.closest('.ah-picker-time-example')).addEventListener('click', () => {
            picker.selectDate(initialTime(), {updateTime: true});
        });
    } else {
        popupFor(element, dateOptions[example]);
    }
}
