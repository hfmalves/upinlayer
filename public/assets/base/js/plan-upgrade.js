(() => {
    const form = document.getElementById('plan-upgrade-form');
    if (!form) return;
    const submit = form.querySelector('[data-upgrade-submit]');
    const error = form.querySelector('[data-upgrade-error]');
    const selection = form.elements.plan_id;
    const quote = form.querySelector('[data-plan-quote]');
    let busy = false;
    const syncSelection = () => {
        const option = selection.selectedOptions[0];
        submit.disabled = busy || !selection.value || option?.hasAttribute('data-current-plan');
        quote.textContent = option?.dataset.quote || '';
    };
    form.addEventListener('change', syncSelection);
    document.getElementById('change-membership').addEventListener('show.bs.modal', () => {
        if (busy) return;
        form.reset();
        error.hidden = true;
        syncSelection();
    });
    syncSelection();
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const selected = selection.value;
        if (busy || !selected || selection.selectedOptions[0]?.hasAttribute('data-current-plan')) return;
        busy = true;
        submit.disabled = true;
        error.hidden = true;
        form.setAttribute('aria-busy', 'true');
        selection.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [form.dataset.csrfHeader]: form.dataset.csrfToken,
                },
                body: JSON.stringify({ plan_id: Number(selected) }),
            });
            const data = await response.json().catch(() => ({}));
            if (data.csrfToken) form.dataset.csrfToken = data.csrfToken;
            if (!response.ok || !data.success) throw new Error(data.message || form.dataset.errorMessage);
            window.location.reload();
        } catch (failure) {
            error.textContent = failure.message || form.dataset.errorMessage;
            error.hidden = false;
        } finally {
            busy = false;
            selection.disabled = false;
            syncSelection();
            form.setAttribute('aria-busy', 'false');
        }
    });
})();
