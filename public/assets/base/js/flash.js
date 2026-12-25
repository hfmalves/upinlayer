/* global showToast */
// Messages that come with the page: from a redirect, or kept while changing page after saving.
(() => {
    const messages = JSON.parse(document.getElementById('flash-toasts')?.textContent || '[]');
    try {
        const kept = sessionStorage.getItem('flash-toast');
        sessionStorage.removeItem('flash-toast');
        if (kept) messages.push(JSON.parse(kept));
    } catch {
        // The browser may refuse the storage. The page works without the message.
    }
    for (const { message, type } of messages) showToast(message, type);
})();
