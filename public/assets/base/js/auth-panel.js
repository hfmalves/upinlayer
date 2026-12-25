/* UI bindings only. Credentials and verification codes use the existing API. */
(() => {
    'use strict';
    function syncCode(input) {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
        for (let digit = 1; digit <= 6; digit++) {
            const field = input.form?.elements.namedItem('d' + digit);
            if (field) field.value = input.value[digit - 1] || '';
        }
    }
    function syncTheme() {
        const dark = document.documentElement.dataset.bsTheme === 'dark';
        document.querySelectorAll('[data-auth-theme-toggle]').forEach(button => {
            button.setAttribute('aria-pressed', String(dark));
            button.querySelector('i')?.setAttribute('class', dark ? 'bi bi-sun' : 'bi bi-moon-stars');
        });
    }
    document.addEventListener('click', event => {
        const toggle = event.target.closest('[data-auth-password-toggle]');
        if (toggle) {
            const input = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            const label = show ? toggle.dataset.hideLabel : toggle.dataset.showLabel;
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('aria-pressed', String(show));
            toggle.querySelector('i')?.setAttribute('class', show ? 'bi bi-eye-slash' : 'bi bi-eye');
            const caption = toggle.querySelector('span');
            if (caption) caption.textContent = label;
        }
        if (event.target.closest('[data-auth-theme-toggle]')) {
            window.ahAppearance?.set('theme', document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark');
            syncTheme();
        }
    });
    document.addEventListener('input', event => {
        if (event.target.matches('[data-auth-code]')) syncCode(event.target);
    });
    document.addEventListener(
        'submit',
        event => {
            const code = event.target.querySelector('[data-auth-code]');
            if (code) syncCode(code);
        },
        true,
    );
    document.addEventListener('ah:appearance', syncTheme);
    syncTheme();
})();
