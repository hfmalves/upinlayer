/* global fieldErrors, showToast */
(() => {
    const modal = document.getElementById('user-create-modal');
    if (!modal) return;
    const config = JSON.parse(document.getElementById('user-page-config').textContent);
    const form = modal.querySelector('form'),
        submit = form.querySelector('[type=submit]');
    let token = config.csrfToken;
    modal.addEventListener('shown.bs.modal', () => form.elements.name.focus());
    modal.addEventListener('hidden.bs.modal', () => fieldErrors.clearAll(form));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        submit.disabled = true;
        submit.querySelector('.spinner-border').hidden = false;
        try {
            const response = await fetch(`${config.baseUrl}/create`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [config.csrfHeader]: token,
                },
                body: JSON.stringify({ name: form.elements.name.value, email: form.elements.email.value }),
            });
            const result = await response.json().catch(() => ({}));
            if (result.csrfToken) token = result.csrfToken;
            if (response.ok && result.success === true) {
                window.location.assign(result.redirect);
                return;
            }
            if (!fieldErrors.show(form, result.errors)) showToast(result.message || config.labels.save_error, 'danger');
        } catch {
            showToast(config.labels.save_error, 'danger');
        }
        submit.disabled = false;
        submit.querySelector('.spinner-border').hidden = true;
    });
    if (location.hash === '#new') window.bootstrap.Modal.getOrCreateInstance(modal).show();
})();
