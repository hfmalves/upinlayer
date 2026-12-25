/* global fieldErrors, showToast */
// Forms inside #page-content: saved in the background, with the answer in a toast.
(() => {
    const content = document.getElementById('page-content');
    if (!content) return;
    let busy = false;

    const reopen = content.querySelector('.modal[data-reopen]');
    if (reopen) window.bootstrap.Modal.getOrCreateInstance(reopen).show();

    // A link such as /account#password opens the modal, also from the same page.
    function openByHash(hash) {
        if (!hash) return;
        const modal = [...content.querySelectorAll('.modal[data-open-hash]')].find(
            item => item.dataset.openHash === hash,
        );
        if (!modal) return;
        history.replaceState(null, '', location.pathname + location.search);
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    window.addEventListener('hashchange', () => openByHash(location.hash));
    openByHash(location.hash);

    content.addEventListener('hidden.bs.modal', event => {
        if (!event.target.hasAttribute('data-clear-on-close')) return;
        const form = event.target.querySelector('form');
        form.reset();
        fieldErrors.clearAll(form);
    });

    async function currentPage() {
        const response = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store' });
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        return response.ok ? page.getElementById('page-content') && page : null;
    }

    function useToken(name, value) {
        for (const field of document.querySelectorAll('input[type="hidden"]')) {
            if (field.name === name) field.value = value;
        }
    }

    /** Another tab or a download may have used the token of this page. */
    async function renewToken(form) {
        const fresh = (await currentPage())?.querySelector('#page-content input[name^="csrf"]');
        if (fresh && form.elements.namedItem(fresh.name)) useToken(fresh.name, fresh.value);
        return Boolean(fresh);
    }

    async function send(form, submitter) {
        const response = await fetch(submitter?.getAttribute('formaction') || form.getAttribute('action'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form, submitter),
        });
        const result = await response.json().catch(() => null);
        if (result?.csrfName) useToken(result.csrfName, result.csrfToken);
        return { status: response.status, redirected: response.redirected, result };
    }

    const fields = form =>
        [...form.elements].filter(field => field.name && !['hidden', 'submit', 'button'].includes(field.type));

    /** Values typed in the other forms, which are not saved yet. */
    function unsaved(saved) {
        const values = [];
        for (const form of content.querySelectorAll('form[method="post"]')) {
            if (form === saved) continue;
            fields(form).forEach((field, position) => {
                const changed =
                    field.type === 'checkbox'
                        ? field.checked !== field.defaultChecked
                        : field.options
                          ? [...field.options].some(option => option.selected !== option.defaultSelected)
                          : field.value !== field.defaultValue;
                if (changed) {
                    values.push([form.getAttribute('action'), position, field.name, field.value, field.checked]);
                }
            });
        }
        return values;
    }

    async function refresh(form) {
        const page = await currentPage();
        if (!page) {
            location.reload();
            return;
        }
        const values = unsaved(form);
        content.replaceChildren(...page.getElementById('page-content').childNodes);
        document.title = page.title;
        // Parts of the layout that show saved data, such as the name of the user.
        for (const part of document.querySelectorAll('[data-page-part]')) {
            const fresh = page.querySelector(`[data-page-part="${part.dataset.pagePart}"]`);
            if (fresh) part.replaceChildren(...fresh.childNodes);
        }
        const forms = [...content.querySelectorAll('form[method="post"]')];
        for (const [action, position, name, value, checked] of values) {
            const target = forms.find(item => item.getAttribute('action') === action);
            const field = target && fields(target)[position];
            if (field?.name !== name) continue;
            if (field.type === 'checkbox') field.checked = checked;
            else field.value = value;
        }
    }

    function closeModal(form) {
        const modal = form.closest('.modal.show');
        if (!modal) return Promise.resolve();
        return new Promise(resolve => {
            modal.addEventListener('hidden.bs.modal', resolve, { once: true });
            window.bootstrap.Modal.getOrCreateInstance(modal).hide();
        });
    }

    function leave(url, message, type) {
        try {
            sessionStorage.setItem('flash-toast', JSON.stringify({ message, type }));
        } catch {
            // Without storage the page changes with no message.
        }
        location.assign(url);
    }

    async function save(form, submitter) {
        const button = submitter || form.querySelector('button:not([type="button"])');
        const spinner = document.createElement('span');
        spinner.className = 'spinner-border spinner-border-sm me-1';
        spinner.setAttribute('aria-hidden', 'true');
        busy = true;
        fieldErrors.clearAll(form);
        form.setAttribute('aria-busy', 'true');
        try {
            let answer = send(form, submitter);
            if (button) {
                button.disabled = true;
                button.prepend(spinner);
            }
            answer = await answer;
            if (answer.status === 403 && !answer.result?.csrfName && (await renewToken(form))) {
                answer = await send(form, submitter);
            }
            if (answer.redirected) {
                // The session ended.
                location.reload();
                return;
            }
            const { result } = answer;
            if (result?.success !== true) {
                if (fieldErrors.show(form, result?.errors)) return;
                showToast((result?.csrfName && result.message) || content.dataset.saveError, 'danger');
                return;
            }
            const next = new URL(result.url);
            if (next.pathname !== location.pathname) {
                leave(result.url, result.message, result.type);
                return;
            }
            await closeModal(form);
            showToast(result.message, result.type);
            // It is already saved: a failure here must not say otherwise.
            await refresh(form).catch(() => location.reload());
            // The answer may ask for a second step, in another modal of the page.
            openByHash(next.hash);
        } catch {
            showToast(content.dataset.saveError, 'danger');
        } finally {
            busy = false;
            spinner.remove();
            if (button) button.disabled = false;
            form.setAttribute('aria-busy', 'false');
        }
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!content.contains(form) || form.getAttribute('method') !== 'post') return;
        event.preventDefault();
        if (busy) return;
        if (form.hasAttribute('data-download')) {
            // The browser receives the file, but the token must be a fresh one.
            await renewToken(form).catch(() => false);
            form.submit();
            return;
        }
        save(form, event.submitter);
    });
})();
