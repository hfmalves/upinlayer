// Error of each field, written under it. The browser never shows its own validation messages.
window.fieldErrors = (() => {
    let total = 0;

    function clear(field) {
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
        const message = document.getElementById(field.getAttribute('aria-describedby') || '');
        if (message?.classList.contains('invalid-feedback')) {
            message.remove();
            field.removeAttribute('aria-describedby');
        }
    }

    const clearAll = form => form.querySelectorAll('.is-invalid').forEach(clear);

    /** False when a message has no field to go under, so that the caller shows it in another way. */
    function show(form, errors) {
        clearAll(form);
        const found = Object.entries(errors || {}).map(([name, message]) => [form.elements.namedItem(name), message]);
        if (!found.length || found.some(([field]) => !field?.classList || field.type === 'hidden')) return false;
        for (const [field, text] of found) {
            const message = document.createElement('div');
            message.className = 'invalid-feedback d-block';
            message.id = `field-error-${++total}`;
            message.textContent = text;
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', message.id);
            (field.closest('[data-field-row]') || field).after(message);
        }
        found[0][0].focus();
        return true;
    }

    document.addEventListener('input', event => {
        if (event.target.classList?.contains('is-invalid')) clear(event.target);
    });

    return { show, clear, clearAll };
})();
