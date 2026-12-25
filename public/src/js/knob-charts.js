import { $, $$ } from './dom.js';

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const wrap = value => (value + 360) % 360;
const format = (value, unit) => unit === '%' ? value + unit : unit ? value + ' ' + unit : String(value);

function pointerAngle(dial, event) {
    const {left, top, width, height} = dial.getBoundingClientRect();
    const x = event.clientX - left - width / 2;
    const y = event.clientY - top - height / 2;
    if (Math.hypot(x, y) < width * .16) return;
    return wrap(Math.atan2(x, -y) * 180 / Math.PI);
}

function initDial(example) {
    const dial = $('[data-knob-dial]', example);
    const slider = $('[data-knob-slider]', dial);
    const output = $('[data-knob-value]', dial);
    const number = $('[data-knob-number]', dial);
    const previous = $('[data-knob-previous]', example);
    const min = Number(slider.min);
    const max = Number(slider.max);
    const start = parseFloat(dial.style.getPropertyValue('--knob-start'));
    const sweep = parseFloat(dial.style.getPropertyValue('--knob-sweep'));
    const toDegrees = value => (value - min) / (max - min) * sweep;
    const display = value => format(value, slider.dataset.unit);
    let committed = slider.valueAsNumber;
    let drag;

    function render() {
        const value = slider.valueAsNumber;
        const label = display(value);
        dial.style.setProperty('--knob-progress', toDegrees(value) + 'deg');
        slider.setAttribute('aria-valuetext', label);
        if (output) output.textContent = label;
        if (number) number.value = slider.value;
    }

    function setValue(value) {
        const before = slider.value;
        slider.valueAsNumber = value;
        if (slider.value !== before) slider.dispatchEvent(new Event('input', {bubbles:true}));
    }

    function commit() {
        const value = slider.valueAsNumber;
        if (value === committed) return;
        if (previous) {
            previous.textContent = display(committed);
            dial.style.setProperty('--knob-previous', toDegrees(committed) + 'deg');
        }
        committed = value;
    }

    slider.addEventListener('input', render);
    slider.addEventListener('change', commit);
    if (number) {
        const applyNumber = () => {
            if (Number.isFinite(number.valueAsNumber)) setValue(number.valueAsNumber);
            number.value = slider.value;
            if (slider.valueAsNumber !== committed) slider.dispatchEvent(new Event('change', {bubbles:true}));
        };
        number.addEventListener('change', applyNumber);
        number.addEventListener('keydown', event => {
            if (event.key === 'Enter') applyNumber();
        });
    }

    function turn(position) {
        setValue(min + (max - min) * position / sweep);
    }

    dial.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0 || drag || event.target === number) return;
        event.preventDefault();
        slider.focus({preventScroll:true});
        const angle = pointerAngle(dial, event);
        if (angle === undefined) return;
        const position = wrap(angle - start);
        const nearest = position <= sweep ? position : position - sweep <= 360 - position ? sweep : 0;
        drag = {id:event.pointerId, angle, position:nearest, value:slider.valueAsNumber};
        dial.setPointerCapture(event.pointerId);
        turn(nearest);
    });

    dial.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId) return;
        const angle = pointerAngle(dial, event);
        if (angle === undefined) return;
        const delta = wrap(angle - drag.angle + 180) - 180;
        drag.angle = angle;
        drag.position = clamp(drag.position + delta, 0, sweep);
        turn(drag.position);
    });

    function finishDrag(event, cancel = false) {
        if (drag?.id !== event.pointerId) return;
        const startValue = drag.value;
        drag = undefined;
        if (cancel) setValue(startValue);
        else if (slider.valueAsNumber !== startValue) slider.dispatchEvent(new Event('change', {bubbles:true}));
    }

    dial.addEventListener('pointerup', event => finishDrag(event));
    dial.addEventListener('pointercancel', event => finishDrag(event, true));
    dial.addEventListener('lostpointercapture', event => finishDrag(event));
    render();
}

function initClock(clock) {
    const hourRing = $('[data-knob-hour]', clock);
    const minuteRing = $('[data-knob-minute]', clock);
    const secondRing = $('[data-knob-second]', clock);
    const time = $('[data-knob-time]', clock);

    function tick() {
        const now = new Date();
        const hours = now.getHours();
        const minutes = now.getMinutes();
        const seconds = now.getSeconds();
        hourRing.style.setProperty('--knob-progress', ((hours % 12 + minutes / 60) * 30) + 'deg');
        minuteRing.style.setProperty('--knob-progress', ((minutes + seconds / 60) * 6) + 'deg');
        secondRing.style.setProperty('--knob-progress', (seconds * 6) + 'deg');
        const label = [hours, minutes, seconds].map(part => String(part).padStart(2, '0')).join(':');
        time.dateTime = label;
        time.textContent = label;
    }

    tick();
    setInterval(tick, 1000);
}

export function initKnobCharts(gallery) {
    for (const example of $$('[data-knob-example]', gallery)) initDial(example);
    initClock($('[data-knob-clock]', gallery));
}
