import { $, $$, handle, hideModal, notice } from './dom.js';

export function initUiKit(root) {
    handle(root, 'click', '[data-kit-copy]', async button => {
        const section = button.closest('.ah-kit-code');
        const code = $('pre code', section);
        const status = $('[data-kit-copy-status]', section);
        try {
            await navigator.clipboard.writeText(code.textContent);
            status.textContent = 'HTML copied.';
        } catch {
            const selection = window.getSelection();
            if (!selection) return;
            const range = document.createRange();
            range.selectNodeContents(code);
            $('pre', section).focus();
            selection.removeAllRanges();
            selection.addRange(range);
            status.textContent = 'HTML selected. Press Ctrl+C or Command+C to copy.';
        }
    });

    handle(root, 'input', '[data-kit-divider] :is(select, input)', input => {
        const preview = input.closest('[data-kit-divider]');
        const rule = $('.ah-kit-divider-rule', preview);
        const tone = $('[name="tone"]', preview).value.toLowerCase();
        const width = $('[name="width"]', preview);
        rule.style.setProperty('--kit-divider-style', $('[name="style"]', preview).value.toLowerCase());
        rule.style.setProperty('--kit-divider-color', tone === 'primary' ? 'var(--ah-brand)' : `var(--bs-${tone})`);
        if (width.validity.valid) rule.style.setProperty('--kit-divider-width', `${width.valueAsNumber}px`);
    });

    handle(root, 'click', '[data-kit-remove-badge]', button => {
        const wrapper = button.closest('[data-kit-badges]');
        const restore = $('[data-kit-reset-badges]', wrapper);
        button.closest('[data-kit-badge]').hidden = true;
        restore.disabled = false;
        ($('[data-kit-badge]:not([hidden]) button', wrapper) || restore).focus();
    });
    handle(root, 'click', '[data-kit-reset-badges]', button => {
        const wrapper = button.closest('[data-kit-badges]');
        for (const badge of $$('[data-kit-badge]', wrapper)) badge.hidden = false;
        button.disabled = true;
        $('[data-kit-badge] button', wrapper)?.focus();
    });

    handle(root, 'click', '[data-kit-step]', button => {
        const demo = button.closest('[data-kit-step-demo]');
        for (const option of $$('[data-kit-step]', demo)) option.setAttribute('aria-pressed', String(option === button));
        for (const panel of $$('[data-kit-step-panel]', demo)) panel.hidden = panel.dataset.kitStepPanel !== button.dataset.kitStep;
    });

    handle(root, 'click', '[data-kit-show-alert]', button => {
        const demo = button.closest('[data-kit-live-alert]');
        const fragment = $('[data-kit-alert-template]', demo).content.cloneNode(true);
        const alert = $('[role="alert"]', fragment);
        alert.addEventListener('closed.bs.alert', () => button.focus(), { once: true });
        $('[data-kit-alert-output]', demo).replaceChildren(fragment);
    });

    handle(root, 'submit', '[data-kit-demo-form]', (form, event) => {
        event.preventDefault();
        if (form.closest('.modal')) hideModal(form);
        const toggle = form.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"]');
        if (toggle) window.bootstrap.Dropdown.getInstance(toggle)?.hide();
        notice('Sample settings saved.');
    });
}
