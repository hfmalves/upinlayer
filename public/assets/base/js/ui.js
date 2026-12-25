(function (global) {
    'use strict';
    const tones = new Set(['primary', 'secondary', 'success', 'danger', 'warning', 'info']);
    const ui = (global.VenddlyUI = global.VenddlyUI || {});
    /** Reusable, escaped label renderer for tables and other interface components. */
    ui.label = function (text, tone = 'secondary', fullWidth = true) {
        tone = tones.has(tone) ? tone : 'secondary';
        const span = document.createElement('span');
        span.className = 'badge rounded-1 py-2 px-2 bg-' + tone + '-subtle text-' + tone + (fullWidth ? ' w-100' : '');
        span.textContent = String(text == null ? '' : text);
        return span.outerHTML;
    };
})(window);
