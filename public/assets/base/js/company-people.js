// Search and pages of the people of a company, and the person of each modal.
// The content of the page is replaced after each save, so nothing is kept from the old elements.
(() => {
    const content = document.getElementById('page-content');
    let page = 0;

    const normalize = text => text.toLocaleLowerCase().replace(/\s+/g, ' ').trim();

    function render() {
        const root = document.getElementById('company-people');
        if (!root) return;
        const size = Number(root.dataset.peopleSize);
        const wanted = normalize(root.querySelector('[data-people-search]').value);
        const rows = [...root.querySelectorAll('[data-person]')];
        const matches = rows.filter(row => normalize(row.textContent).includes(wanted));
        const pages = Math.max(1, Math.ceil(matches.length / size));
        page = Math.min(Math.max(page, 0), pages - 1);
        const visible = matches.slice(page * size, (page + 1) * size);
        for (const row of rows) {
            row.hidden = !visible.includes(row);
        }
        root.querySelector('[data-people-empty]').hidden = matches.length > 0;
        root.querySelector('[data-people-count]').textContent = matches.length;
        root.querySelector('[data-people-page]').textContent = `${page + 1} / ${pages}`;
        root.querySelector('[data-people-move="-1"]').disabled = page === 0;
        root.querySelector('[data-people-move="1"]').disabled = page >= pages - 1;
    }

    content.addEventListener('input', event => {
        if (!event.target.matches('[data-people-search]')) return;
        page = 0;
        render();
    });

    content.addEventListener('click', event => {
        const button = event.target.closest('[data-people-move]');
        if (!button) return;
        page += Number(button.dataset.peopleMove);
        render();
    });

    content.addEventListener('show.bs.modal', event => {
        const form = event.target.querySelector('[data-person-action]');
        const values = event.relatedTarget?.dataset.personValues;
        if (!form || !values) return;
        const person = JSON.parse(values);
        form.setAttribute('action', form.dataset.personAction.replace('{id}', person.id));
        for (const [name, value] of Object.entries(person)) {
            const field = form.elements.namedItem(name);
            if (field) field.value = value ?? '';
        }
        const label = form.querySelector('[data-person-name]');
        if (label) label.textContent = `${person.name} (${person.email})`;
    });

    new MutationObserver(render).observe(content, { childList: true });
})();
