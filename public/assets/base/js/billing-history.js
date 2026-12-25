(() => {
    const root = document.getElementById('billing-history');
    if (!root) return;
    const find = name => root.querySelector(`[data-billing-${name}]`);
    const locale = root.dataset.locale;
    const list = find('list'),
        empty = find('empty');
    const rows = [...list.querySelectorAll('tr[data-id]')];
    const fields = ['search', 'number', 'date', 'due', 'plan', 'total', 'status', 'paid'];
    const sort = { field: 'date', direction: -1 };
    const normalize = value =>
        String(value ?? '')
            .toLocaleLowerCase(locale)
            .trim();
    const number = value => new Intl.NumberFormat(locale).format(value);
    let page = 0,
        matches = [];

    const columns = Object.fromEntries(
        [...root.querySelectorAll('[data-sort-column]')].map((heading, index) => [heading.dataset.sortColumn, index]),
    );
    const partial = ['number', 'total'],
        exact = ['date', 'due', 'plan', 'status', 'paid'];
    const text = (row, field) => row.cells[columns[field]].textContent.trim().replace(/\s+/g, ' ');
    function select() {
        const filter = Object.fromEntries(fields.map(field => [field, find(field).value]));
        const value = row =>
            sort.field === 'total'
                ? Number(row.dataset.total)
                : sort.field === 'status'
                  ? text(row, 'status')
                  : row.dataset[sort.field];
        return rows
            .filter(
                row =>
                    normalize(
                        Object.keys(columns)
                            .map(field => text(row, field))
                            .join(' ') +
                            ' ' +
                            row.dataset.receiptNumber,
                    ).includes(normalize(filter.search)) &&
                    partial.every(field => normalize(text(row, field)).includes(normalize(filter[field]))) &&
                    exact.every(field => !filter[field] || row.dataset[field] === filter[field]),
            )
            .sort((a, b) => {
                const left = value(a),
                    right = value(b);
                if (left === '' || right === '') return left === right ? 0 : left === '' ? 1 : -1;
                return (
                    (typeof left === 'number' ? left - right : left.localeCompare(right, locale, { numeric: true })) *
                    sort.direction
                );
            });
    }
    function render() {
        matches = select();
        const size = Number(find('size').value),
            pages = Math.ceil(matches.length / size);
        page = Math.max(0, Math.min(page, pages - 1));
        const visible = matches.slice(page * size, (page + 1) * size);
        list.replaceChildren(...(visible.length ? visible : [empty]));
        empty.hidden = visible.length > 0;
        empty.cells[0].textContent = rows.length ? empty.dataset.noResults : empty.dataset.noHistory;
        find('count').textContent =
            `${root.dataset.resultsLabel}: ${number(matches.length)} · ${number(visible.length ? page * size + 1 : 0)}–${number(Math.min((page + 1) * size, matches.length))}`;
        find('page').textContent = `${number(page + 1)} / ${number(pages || 1)}`;
        find('prev').disabled = page === 0;
        find('next').disabled = page >= pages - 1;
        for (const heading of root.querySelectorAll('[data-sort-column]')) {
            const selected = heading.dataset.sortColumn === sort.field;
            heading.setAttribute('aria-sort', selected ? (sort.direction === 1 ? 'ascending' : 'descending') : 'none');
            heading.querySelector('i').className =
                'bi opacity-50 ' +
                (selected ? (sort.direction === 1 ? 'bi-sort-down' : 'bi-sort-up') : 'bi-arrow-down-up');
        }
    }
    for (const name of [...fields, 'size'])
        find(name).addEventListener(['search', ...partial].includes(name) ? 'input' : 'change', () => {
            page = 0;
            render();
        });
    for (const button of root.querySelectorAll('[data-billing-sort]'))
        button.addEventListener('click', () => {
            const field = button.dataset.billingSort;
            sort.direction = sort.field === field ? -sort.direction : 1;
            sort.field = field;
            page = 0;
            render();
        });
    find('clear').addEventListener('click', () => {
        for (const name of fields) find(name).value = '';
        page = 0;
        render();
    });
    find('prev').addEventListener('click', () => {
        page--;
        render();
    });
    find('next').addEventListener('click', () => {
        page++;
        render();
    });
    find('refresh').addEventListener('click', () => window.location.reload());
    find('export').addEventListener('click', () => {
        const cell = value =>
            '"' +
            String(value ?? '')
                .replace(/^[\s]*[=+@-]/, "'$&")
                .replaceAll('"', '""') +
            '"';
        const headings = [...root.querySelectorAll('[data-sort-column]')].map(heading => heading.textContent.trim());
        const lines = [headings, ...matches.map(row => Object.keys(columns).map(field => text(row, field)))];
        const url = URL.createObjectURL(
            new Blob(['\uFEFF' + lines.map(line => line.map(cell).join(',')).join('\r\n')], {
                type: 'text/csv;charset=utf-8',
            }),
        );
        const link = document.createElement('a');
        link.href = url;
        link.download = 'billing.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
    render();
})();
