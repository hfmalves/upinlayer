/* global showToast */
(() => {
    /* Group cards: one modal creates and edits, another confirms the removal. */
    // The page is replaced after each save, so the modals are found by the event.
    document.addEventListener('show.bs.modal', event => {
        const modal = event.target,
            form = modal.querySelector('form'),
            values = event.relatedTarget?.dataset;
        if (modal.id === 'group-form-modal') {
            const editing = values.groupName !== undefined;
            form.action = values.groupAction;
            form.elements.name.value = values.groupName ?? '';
            form.elements.description.value = values.groupDescription ?? '';
            form.elements.is_active.checked = values.groupActive !== '0';
            form.querySelector('[data-group-status]').hidden = !editing;
            document.getElementById('group-form-title').textContent = editing
                ? modal.dataset.titleEdit
                : modal.dataset.titleNew;
        }
        if (modal.id === 'group-delete-modal') {
            form.action = values.groupAction;
            modal.querySelector('[data-group-label]').textContent = values.groupName;
        }
    });
    document.addEventListener('shown.bs.modal', event => {
        if (event.target.id === 'group-form-modal') event.target.querySelector('[name=name]').focus();
    });

    /* Permissions of one group */
    const rules = document.getElementById('group-rules');
    if (!rules) return;
    const submit = rules.querySelector('[type=submit]');
    const boxes = [...rules.querySelectorAll('[name="permissions[]"]')];
    const state = () => boxes.map(box => Number(box.checked)).join('');
    let saved = state(),
        busy = false;
    const count = list => `${list.filter(box => box.checked).length} / ${list.length}`;
    function refresh() {
        for (const module of rules.querySelectorAll('[data-module]')) {
            const own = boxes.filter(box => module.contains(box)),
                all = module.querySelector('[data-module-all]');
            module.querySelector('[data-module-count]').textContent = count(own);
            all.checked = own.every(box => box.checked);
            all.indeterminate = !all.checked && own.some(box => box.checked);
        }
        rules.querySelector('[data-total-count]').textContent = count(boxes);
    }
    rules.addEventListener('change', event => {
        if (event.target.matches('[data-module-all]')) {
            const module = event.target.closest('[data-module]');
            for (const box of boxes) if (module.contains(box)) box.checked = event.target.checked;
        }
        refresh();
    });
    refresh();

    let leaving = false;
    const dirty = () => !leaving && state() !== saved;
    rules.querySelector('[data-group-back]').addEventListener('click', event => {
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

    rules.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !submit) return;
        const body = new FormData(rules),
            sent = state();
        busy = true;
        submit.disabled = true;
        submit.querySelector('.spinner-border').hidden = false;
        try {
            const response = await fetch(rules.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const result = await response.json().catch(() => ({}));
            const token = result.csrfName && rules.elements.namedItem(result.csrfName);
            if (token) token.value = result.csrfToken;
            if (!response.ok || result.success !== true) throw new Error(result.message || rules.dataset.saveError);
            saved = sent;
            showToast(result.message, 'success');
        } catch (error) {
            showToast(error instanceof TypeError ? rules.dataset.saveError : error.message, 'danger');
        } finally {
            busy = false;
            submit.disabled = false;
            submit.querySelector('.spinner-border').hidden = true;
        }
    });
})();
