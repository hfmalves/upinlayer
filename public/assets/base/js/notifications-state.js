// Loaded before the theme, which keeps the read notices in the browser. The server is the one that knows.
(() => {
    const key = 'ah-admin:header-notifications';
    const rows = [...document.querySelectorAll('#header-notifications [data-notice-id]')];
    const readIds = rows.filter(row => !row.hasAttribute('data-notice-unread')).map(row => row.dataset.noticeId);
    try {
        const saved = JSON.parse(localStorage.getItem(key)) ?? {};
        localStorage.setItem(key, JSON.stringify({ readIds, muted: saved.muted === true }));
    } catch {
        // Without browser storage the theme uses the state of the page.
    }
})();
