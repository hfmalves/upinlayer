/* Search at the top: the theme filters the pages, this adds the records and the keyboard for both. */
(() => {
    const modal = document.getElementById('site-search');
    const box = modal?.querySelector('[data-search-records]');
    if (!box) {
        return;
    }
    const input = document.getElementById('route-search');
    const empty = modal.querySelector('[data-search-empty]');
    const visible = () => [...modal.querySelectorAll('[data-search-item], [data-search-record]')].filter(link => link.getClientRects().length);
    let timer;
    let request;

    const show = groups => {
        box.replaceChildren(...groups.flatMap(group => {
            const title = document.createElement('h3');
            title.className = 'small ah-muted mt-3 mb-1';
            title.textContent = group.name;
            return [title, ...group.items.map(item => {
                const link = document.createElement('a');
                link.className = 'dropdown-item d-flex align-items-center gap-2 rounded py-2';
                link.href = item.url;
                link.dataset.searchRecord = '';
                const icon = document.createElement('i');
                icon.className = 'bi ' + group.icon;
                icon.setAttribute('aria-hidden', 'true');
                const name = document.createElement('span');
                name.className = 'text-truncate';
                name.textContent = item.title;
                const text = document.createElement('small');
                text.className = 'ah-muted ms-auto text-truncate';
                text.textContent = item.text;
                link.append(icon, name, text);
                return link;
            })];
        }));
    };
    const search = async text => {
        request = new AbortController();
        const { signal } = request;
        let groups = [];
        try {
            const answer = await fetch(`${box.dataset.searchRecords}?q=${encodeURIComponent(text)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, signal,
            });
            groups = answer.ok ? (await answer.json()).groups : [];
        } catch {
            // Without connection the pages can still be found.
        }
        if (!signal.aborted) {
            show(groups);
            empty.hidden = visible().length > 0;
        }
    };
    const stop = () => {
        clearTimeout(timer);
        request?.abort();
    };
    input.addEventListener('input', () => {
        stop();
        const text = input.value.trim();
        if (text.length < 2) {
            show([]);
            return;
        }
        // "Nothing found" only after the answer.
        empty.hidden = true;
        timer = setTimeout(() => search(text), 250);
    });
    modal.addEventListener('hidden.bs.modal', () => {
        stop();
        show([]);
    });
    modal.addEventListener('keydown', event => {
        const links = visible();
        const at = links.indexOf(document.activeElement);
        if (event.key === 'Enter' && event.target === input) {
            event.preventDefault();
            links[0]?.click();
        } else if (['ArrowDown', 'ArrowUp'].includes(event.key) && (event.target === input || at >= 0)) {
            event.preventDefault();
            const next = at + (event.key === 'ArrowDown' ? 1 : -1);
            (next < 0 ? (at < 0 ? links.at(-1) : input) : links[next] ?? links[0])?.focus();
        } else {
            return;
        }
        event.stopImmediatePropagation();
    }, true);
})();
