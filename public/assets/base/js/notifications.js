// Loaded after the theme: translates the bell and saves on the server what was read.
(() => {
    const inbox = document.getElementById('header-notifications');
    if (!inbox) return;
    const config = JSON.parse(document.getElementById('shell-config').textContent);
    const trigger = document.querySelector('[aria-controls="header-notifications"]');
    const rows = [...inbox.querySelectorAll('[data-notice-id]')];
    const isUnread = row => row.hasAttribute('data-notice-unread');
    let known = new Map(rows.map(row => [row, isUnread(row)]));

    const translate = () => {
        const total = rows.filter(isUnread).length;
        const none = rows.length ? config.allRead : config.empty;
        const summary = total ? config.unread.replace('{0}', total) : none;
        inbox.querySelector('[data-notice-summary]').textContent = summary;
        inbox.querySelector('[data-notice-empty]').hidden = rows.some(row => !row.hidden);
        trigger.setAttribute('aria-label', config.notifications + ', ' + summary);
        for (const row of rows) {
            const button = row.querySelector('[data-notice-toggle]');
            button.title = isUnread(row) ? config.markRead : config.markUnread;
            button.setAttribute('aria-label', button.title);
        }
    };
    const save = changes =>
        fetch(config.notificationsUrl, {
            method: 'POST',
            keepalive: true,
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(changes),
        }).catch(() => {});

    inbox.addEventListener('click', event => {
        const changed = rows.filter(row => isUnread(row) !== known.get(row));
        const ids = unread => changed.filter(row => isUnread(row) === unread).map(row => Number(row.dataset.noticeId));
        if (event.target.closest('[data-notices-read]')) {
            save({ all: true });
        } else if (changed.length) {
            save({ read: ids(false), unread: ids(true) });
        }
        known = new Map(rows.map(row => [row, isUnread(row)]));
        translate();
    });
    // Another tab of the same browser already saved its change.
    window.addEventListener('storage', () => {
        known = new Map(rows.map(row => [row, isUnread(row)]));
        translate();
    });
    document.addEventListener('ah:appearance', translate);
    translate();
})();
