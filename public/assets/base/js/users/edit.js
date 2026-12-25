/* global fieldErrors, showToast */
(() => {
    const root = document.getElementById('user-edit');
    if (!root) return;
    const config = JSON.parse(document.getElementById('user-page-config').textContent);
    const { labels } = config;
    const address = `${config.baseUrl}/${config.id}`;
    const profile = document.getElementById('user-profile-form');
    const selects = [...document.querySelectorAll('[data-permission]')];
    const button = root.querySelector('[data-user-save]');
    let token = config.csrfToken;

    async function request(url, payload) {
        const options = {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        };
        if (payload) {
            options.method = 'POST';
            Object.assign(options.headers, { 'Content-Type': 'application/json', [config.csrfHeader]: token });
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(url, options),
            result = await response.json().catch(() => ({}));
        if (result.csrfToken) token = result.csrfToken;
        if (!response.ok || result.success !== true) {
            throw Object.assign(new Error(result.message || labels.save_error), { fields: result.errors });
        }
        return result;
    }
    /** The errors of the fields go under those of the form; the others are shown in a toast. */
    async function run(control, task, form) {
        if (control.disabled) return;
        control.disabled = true;
        control.querySelector('.spinner-border').hidden = false;
        if (form) fieldErrors.clearAll(form);
        try {
            showToast(await task(), 'success');
        } catch (error) {
            if (form === profile && error.fields) {
                // The field can only be seen and focused while its tab is open.
                window.bootstrap.Tab.getOrCreateInstance(profileTab).show();
            }
            if (form && fieldErrors.show(form, error.fields)) return;
            showToast(error instanceof TypeError ? labels.save_error : error.message, 'danger');
        } finally {
            control.disabled = false;
            control.querySelector('.spinner-border').hidden = true;
        }
    }

    const profileData = () => Object.fromEntries(new FormData(profile));
    const overrides = () => Object.fromEntries(selects.map(select => [select.dataset.permission, select.value]));
    // A read-only page has disabled fields and nothing to save.
    const snapshot = () => ({ profile: JSON.stringify(profileData()), overrides: JSON.stringify(overrides()) });
    let saved = snapshot(),
        leaving = false;
    const dirty = () => !leaving && Object.entries(snapshot()).some(([key, value]) => saved[key] !== value);

    function showEffective(matrix) {
        for (const permission of matrix.flatMap(row => Object.values(row.actions))) {
            const target = root.querySelector(`[data-effective="${permission.id}"]`);
            if (!target) continue;
            target.className = 'd-block mt-1 text-nowrap ' + (permission.effective ? 'text-success' : 'ah-muted');
            const icon = document.createElement('i');
            icon.className = 'bi ' + (permission.effective ? 'bi-check-circle' : 'bi-x-circle');
            icon.setAttribute('aria-hidden', 'true');
            target.replaceChildren(icon, ' ' + (permission.effective ? labels.is_allowed : labels.is_denied));
            target.title = labels.effective;
        }
    }
    function summary(user, stats) {
        for (const key of ['name', 'email']) root.querySelector(`[data-summary=${key}]`).textContent = user[key];
        const tag = root.querySelector('[data-summary=status]');
        tag.className = 'badge rounded-pill ah-tag ah-tag-' + (user.status ? 'success' : 'warning');
        tag.textContent = user.status ? labels.active : labels.inactive;
        root.querySelector('[data-stat=allowed]').textContent = `${stats.allowed} / ${selects.length}`;
        root.querySelector('[data-stat=overrides]').textContent = stats.overrides;
        document.querySelector('.ah-page-heading h1').textContent = user.name;
        document.querySelector('.ah-page-heading [aria-current]').textContent = user.name;
    }
    showEffective(config.matrix);
    summary(config.user, config.stats);

    /* Saves whatever changed in either tab. */
    async function save() {
        const now = snapshot();
        if (now.profile !== saved.profile) {
            const data = profileData();
            await request(`${address}/update`, data);
            saved.profile = now.profile;
        }
        if (now.overrides !== saved.overrides) {
            await request(`${address}/permissions`, { overrides: overrides() });
            saved.overrides = now.overrides;
        }
        const detail = await request(`${address}/data`);
        showEffective(detail.matrix);
        summary(detail.user, detail.stats);
        return labels.saved;
    }
    const profileTab = document.getElementById('user-tab-profile');
    function submit() {
        if (button) run(button, save, profile);
    }
    button?.addEventListener('click', submit);
    for (const form of [profile, document.getElementById('user-permissions-form')])
        form.addEventListener('submit', event => {
            event.preventDefault();
            submit();
        });

    /* First access */
    const invite = root.querySelector('[data-user-invite]');
    invite?.addEventListener('click', () => {
        if (dirty()) {
            showToast(labels.save_first, 'warning');
            return;
        }
        run(invite, async () => (await request(`${address}/invite`, { send: true })).message);
    });
    const passwordModal = document.getElementById('user-password-modal');
    passwordModal?.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        const form = event.currentTarget;
        const setPassword = async () => {
            const { message } = await request(`${address}/password`, { password: form.elements.password.value });
            window.bootstrap.Modal.getInstance(passwordModal).hide();
            return message;
        };
        run(form.querySelector('[type=submit]'), setPassword, form);
    });
    passwordModal?.addEventListener('hidden.bs.modal', () => {
        const form = passwordModal.querySelector('form');
        form.reset();
        fieldErrors.clearAll(form);
    });

    /* Tabs and leaving */
    const tabs = [...document.querySelectorAll('[data-user-tab]')];
    for (const tab of tabs)
        tab.addEventListener('shown.bs.tab', () => {
            for (const item of tabs) item.toggleAttribute('aria-current', item === tab);
            history.replaceState(null, '', location.pathname + location.search + tab.hash);
        });
    const linked = tabs.find(tab => tab.hash === location.hash);
    if (linked) window.bootstrap.Tab.getOrCreateInstance(linked).show();
    root.querySelector('[data-user-back]').addEventListener('click', event => {
        if (!dirty()) return;
        event.preventDefault();
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('discard-modal')).show();
    });
    document.querySelector('[data-discard-leave]').addEventListener('click', () => {
        leaving = true;
    });
    window.addEventListener('beforeunload', event => {
        if (dirty()) event.preventDefault();
    });
})();
