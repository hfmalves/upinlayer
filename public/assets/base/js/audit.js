(() => {
    const form = document.getElementById('audit-log');
    if (!form) return;
    let pending = null;
    let timer = null;

    /** Brings the same page with other filters and replaces only what depends on them. */
    async function load(url, focus) {
        clearTimeout(timer);
        pending?.abort();
        const current = (pending = new AbortController());
        const error = form.querySelector('[data-audit-error]');
        form.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', signal: current.signal });
            const content = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!response.ok) throw new Error(response.statusText);
            // Without the table, the session ended and this is the sign-in page.
            if (!content.getElementById('audit-log')) {
                location.reload();
                return;
            }
            for (const part of content.querySelectorAll('[data-audit-part]')) {
                form.querySelector(`[data-audit-part="${part.dataset.auditPart}"]`).replaceWith(part);
            }
            history.replaceState(null, '', url);
            error.hidden = true;
            if (focus) form.querySelector(`[data-audit-link="${focus}"]`)?.focus();
        } catch (reason) {
            if (reason.name !== 'AbortError') error.hidden = false;
        } finally {
            if (pending === current) form.setAttribute('aria-busy', 'false');
        }
    }

    function address() {
        const query = new URLSearchParams([...new FormData(form)].filter(([, value]) => value !== ''));
        // form.action would be the filter with that name.
        return form.getAttribute('action') + '?' + query;
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        load(address());
    });
    form.addEventListener('input', event => {
        if (event.target.type !== 'search') return;
        clearTimeout(timer);
        timer = setTimeout(() => load(address()), 300);
    });
    form.addEventListener('change', event => {
        if (event.target.type !== 'search') load(address());
    });
    form.addEventListener('click', event => {
        const link = event.target.closest('a[data-audit-link]');
        if (link?.href) {
            event.preventDefault();
            load(link.href, link.dataset.auditLink);
        }
        if (event.target.closest('[data-audit-clear]')) {
            event.preventDefault();
            for (const field of form.querySelectorAll('[data-audit-filter]')) field.value = '';
            load(address());
        }
        const button = event.target.closest('[data-audit-open]');
        if (button) {
            const modal = document.getElementById('audit-modal');
            modal
                .querySelector('.modal-body')
                .replaceChildren(button.parentElement.querySelector('template').content.cloneNode(true));
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });
})();
