/* global fieldErrors, showToast */
(() => {
    const form = document.getElementById('company-form');
    const submit = form?.querySelector('[data-company-save]');
    if (!submit) return;
    const input = form.querySelector('[data-logo-input]');
    const preview = form.querySelector('[data-logo-preview]');
    const placeholder = form.querySelector('[data-logo-placeholder]');
    const message = form.querySelector('[data-logo-message]');
    let saved = preview.getAttribute('src') || '',
        objectUrl = null,
        busy = false;

    const show = url => {
        if (url) preview.src = url;
        else preview.removeAttribute('src');
        preview.hidden = !url;
        placeholder.hidden = Boolean(url);
    };
    const release = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    };
    const logoError = text => {
        message.textContent = text || '';
        message.hidden = !text;
    };

    preview.addEventListener('error', () => show(''));
    form.querySelector('[data-logo-pick]').addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
        logoError('');
        release();
        const file = input.files[0];
        if (!file) {
            show(saved);
            return;
        }
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            input.value = '';
            show(saved);
            logoError(form.dataset.logoError);
            return;
        }
        objectUrl = URL.createObjectURL(file);
        show(objectUrl);
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        busy = true;
        submit.disabled = true;
        logoError('');
        fieldErrors.clearAll(form);
        form.setAttribute('aria-busy', 'true');
        submit.querySelector('.spinner-border').hidden = false;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const result = await response.json().catch(() => ({}));
            const token = result.csrfName && form.elements.namedItem(result.csrfName);
            if (token) token.value = result.csrfToken;
            if (!response.ok || result.success !== true) {
                const { logo_file: logo, ...errors } = result.errors || {};
                logoError(logo);
                if (fieldErrors.show(form, errors) || logo) return;
                throw new Error(result.message || form.dataset.saveError);
            }
            saved = result.logoUrl || '';
            input.value = '';
            release();
            show(saved);
            showToast(result.message, 'success');
        } catch (error) {
            showToast(error instanceof TypeError ? form.dataset.saveError : error.message, 'danger');
        } finally {
            busy = false;
            submit.disabled = false;
            form.setAttribute('aria-busy', 'false');
            submit.querySelector('.spinner-border').hidden = true;
        }
    });
})();
