import { $, $$ } from '../dom.js';

export function pagination(root, render, defaultSize = 8) {
    const pager = $('[data-register-pager]',root);
    const size = $('[data-register-size]',root);
    const label = $('[data-register-count]',pager);
    const position = $('[data-register-page]',pager);
    const [previous,next] = $$('[data-register-step]',pager);
    let page = 0;

    function reset() {
        page = 0;
        render();
    }

    size?.addEventListener('change',reset);
    for (const button of [previous,next]) button.addEventListener('click',() => {
        page += Number(button.dataset.registerStep);
        render();
        if (button.disabled) (button === next ? previous : next).focus();
    });

    return {
        reset,
        slice(records) {
            const limit = Number(size?.value) || defaultSize;
            const count = records.length;
            const pages = Math.max(1,Math.ceil(count / limit));
            page = Math.max(0,Math.min(page,pages - 1));
            const start = page * limit;
            const end = Math.min(count,start + limit);
            pager.hidden = count === 0;
            label.textContent = `Showing ${start + 1}–${end} of ${count}`;
            position.textContent = `Page ${page + 1} of ${pages}`;
            previous.disabled = page === 0;
            next.disabled = page === pages - 1;
            return records.slice(start,end);
        }
    };
}
