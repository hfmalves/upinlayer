// Modals shared by all the rows of a list. The button of each row brings the record and fills in the modal:
//   button: data-record='{"id": 5, "name": "..."}'
//   form:   data-record-action="/path/{id}"
//   text:   data-record-text="name"
(() => {
    document.addEventListener('show.bs.modal', event => {
        const form = event.target.querySelector('form[data-record-action]');
        const json = event.relatedTarget?.dataset.record;
        if (!form || !json) return;
        const record = JSON.parse(json);
        form.setAttribute('action', form.dataset.recordAction.replace('{id}', record.id));
        for (const [name, value] of Object.entries(record)) {
            const field = form.elements.namedItem(name);
            if (field) field.value = value ?? '';
        }
        for (const text of form.querySelectorAll('[data-record-text]')) {
            text.textContent = record[text.dataset.recordText] ?? '';
        }
    });
})();
