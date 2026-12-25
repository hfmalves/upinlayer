import { $, $$, handle, hideModal, notice, status } from './dom.js';

function syncConstraints(form) {
    const start = $('[data-date-start]', form);
    if (start) $('[data-date-end]', form).min = start.value;
    const password = $('[data-password-source]', form);
    if (password) {
        const confirmation = $('[data-password-match]', form);
        confirmation.setCustomValidity(confirmation.value === password.value ? '' : 'Passwords must match.');
    }
}

function resetFeedback(form) {
    form.classList.remove('was-validated');
    requestAnimationFrame(() => syncConstraints(form));
    const range = $('[data-native-range]', form);
    if (range) requestAnimationFrame(() => updateRange(range));
    $$('[data-catalog-password]',form).forEach(button => showPassword(button, false));
    status(form, '', '', '[data-form-status]');
}

function updateRange(range) {
    $('[data-range-output]', range.form).value = range.value + '%';
}

function showPassword(button, show) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    input.type = show ? 'text' : 'password';
    const action = show ? 'Hide' : 'Show';
    $('span', button).textContent = action;
    button.setAttribute('aria-label', action + ' ' + button.dataset.catalogPassword);
    $('i', button).classList.replace(show ? 'bi-eye' : 'bi-eye-slash', show ? 'bi-eye-slash' : 'bi-eye');
}

function reviewRows(step) {
    return Array.from(step.elements).filter(control => control.name).map(control => {
        const label = control.labels[0];
        const title = (label?.querySelector('span') || label)?.textContent.trim() || control.name;
        const value = control.type === 'checkbox' ? (control.checked ? 'On' : 'Off') : control.value || '—';
        return [title, value];
    });
}

function initWizard(wizard) {
    const steps = $$('[data-wizard-step]', wizard);
    const labels = $$('[data-wizard-label]', wizard);
    const back = $('[data-wizard-back]', wizard);
    const next = $('[data-wizard-next]', wizard);
    const skip = $('[data-wizard-skip]', wizard);
    const review = $('[data-wizard-review]', wizard);
    const feedback = $('[data-wizard-status]', wizard);
    const done = wizard.dataset.wizardFinish;
    const skipped = new Set();
    let step = 0;

    function summarize() {
        const previousSteps = steps.slice(0, -1);
        const values = previousSteps.flatMap((fieldset, index) => skipped.has(index)
            ? [[$('legend', fieldset).textContent, 'Skipped']]
            : reviewRows(fieldset));
        review.replaceChildren(...values.map(([title, value]) => {
            const row = document.createElement('div');
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = title;
            description.textContent = value;
            row.append(term, description);
            return row;
        }));
    }

    function show(index) {
        step = index;
        const active = steps[index];
        const isReview = index === steps.length - 1;
        steps.forEach(fieldset => { fieldset.disabled = fieldset.hidden = fieldset !== active; });
        labels.forEach((label, i) => {
            const previous = i < index;
            const wasSkipped = skipped.has(i);
            label.classList.toggle('complete', previous && !wasSkipped);
            label.classList.toggle('skipped', previous && wasSkipped);
            if (i === index) label.setAttribute('aria-current', 'step');
            else label.removeAttribute('aria-current');
        });
        back.hidden = index === 0;
        skip.hidden = !active.hasAttribute('data-optional');
        next.textContent = isReview ? done : 'Continue';
        feedback.textContent = '';
        if (isReview) summarize();
        const legend = $('legend', active);
        legend.tabIndex = -1;
        legend.focus();
    }

    back.addEventListener('click', () => show(step - 1));
    skip.addEventListener('click', () => {
        skipped.add(step);
        show(step + 1);
    });
    wizard.addEventListener('submit', event => {
        event.preventDefault();
        syncConstraints(wizard);
        if (!wizard.reportValidity()) return;
        if (step === steps.length - 1) {
            wizard.reset();
            skipped.clear();
            show(0);
            feedback.textContent = wizard.dataset.wizardSuccess;
            notice(wizard.dataset.wizardSuccess);
            return;
        }
        skipped.delete(step);
        show(step + 1);
    });
}

export function initCatalogForms() {
    handle(document, 'input', '[data-native-range]', updateRange);
    handle(document, 'input', '[data-date-start], [data-password-source], [data-password-match]', input => syncConstraints(input.form));
    handle(document, 'click', '[data-catalog-password]', button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        showPassword(button, input.type === 'password');
    });

    for (const form of $$('[data-demo-form]')) {
        form.addEventListener('submit', event => {
            event.preventDefault();
            const message = form.dataset.demoForm;
            status(form, message, 'success', '[data-form-status]');
            if (form.hasAttribute('data-close-on-save')) {
                form.reset();
                hideModal(form);
            }
            notice(message);
        });
        form.addEventListener('reset', () => resetFeedback(form));
    }
    for (const form of $$('[data-validate]')) {
        form.addEventListener('submit', event => {
            event.preventDefault();
            syncConstraints(form);
            form.classList.add('was-validated');
            const valid = form.checkValidity();
            if (!valid) $(':invalid', form)?.focus();
            status(form, valid ? 'Sample saved.' : 'Correct the highlighted fields.', valid ? 'success' : 'danger', '[data-form-status]');
        });
        form.addEventListener('reset', () => resetFeedback(form));
    }
    for (const form of $$('[data-mega-options]')) {
        const output = $('[data-mega-output]', form);
        form.addEventListener('submit', event => {
            event.preventDefault();
            const label = input => document.getElementById(input.getAttribute('aria-labelledby')).textContent;
            const dashboard = label($('input[name="dashboard"]:checked', form));
            const widgets = $$('input[name="widgets"]:checked', form).map(label);
            output.textContent = `${dashboard} with ${widgets.length ? widgets.join(', ') : 'no widgets selected'}.`;
        });
        form.addEventListener('change', () => { output.textContent = ''; });
        form.addEventListener('reset', () => { output.textContent = ''; });
    }
    $$('[data-wizard]').forEach(initWizard);
}
