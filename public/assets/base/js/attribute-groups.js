// Shows only the fields of the chosen groups. The server ignores the others.
//   groups:   <div data-checks="groups"> with <input type="checkbox" name="groups[]" value="1">
//   category: <option data-groups="1,2">, brings its own groups
//   field:    <div data-groups="1,2">
// And the ones that depend on another field: <div data-when="connection" data-values="api_json,api_xml">
(() => {
    const ids = text => (text ? text.split(',') : []);
    function update(form) {
        for (const field of form?.querySelectorAll('[data-when]') ?? []) {
            field.hidden = !ids(field.dataset.values).includes(form.elements.namedItem(field.dataset.when).value);
        }
        if (!form?.querySelector('[data-checks="groups"]')) return;
        const chosen = new Set(ids(form.elements.namedItem('category_id')?.selectedOptions[0]?.dataset.groups));
        for (const check of form.querySelectorAll('[data-checks="groups"] input:checked')) chosen.add(check.value);
        for (const field of form.querySelectorAll('div[data-groups]')) {
            field.hidden = !ids(field.dataset.groups).some(id => chosen.has(id));
        }
    }
    document.addEventListener('change', event => update(event.target.form));
    // After record-modals.js has filled in the other fields.
    document.addEventListener('show.bs.modal', event => {
        const form = event.target.querySelector('form');
        const record = event.relatedTarget?.dataset.record;
        if (form && record) {
            const values = JSON.parse(record);
            for (const list of form.querySelectorAll('[data-checks]')) {
                const chosen = ids(values[list.dataset.checks]);
                for (const check of list.querySelectorAll('input')) check.checked = chosen.includes(check.value);
            }
        }
        update(form);
    });
})();
