// Translations of a form, one language at a time (see modules/Catalog/Views/languages.php).
//   block:  <section data-translations data-full="..." data-partial="..." data-empty="...">
//   field:  data-translates="name", shows the text of the main language as a guide
(() => {
    const icons = {
        full: 'bi bi-check-circle-fill text-success bg-white rounded-circle',
        partial: 'bi bi-circle-half',
        empty: 'bi bi-circle opacity-50',
    };

    function update(form) {
        const block = form?.querySelector('[data-translations]');
        if (!block) return;
        for (const tab of block.querySelectorAll('[role="tab"]')) {
            const panel = block.querySelector(tab.dataset.bsTarget);
            let total = 0;
            let filled = 0;
            for (const field of panel.querySelectorAll('[data-translates]')) {
                const main = form.elements.namedItem(field.dataset.translates);
                field.placeholder = main?.value ?? '';
                // Without a text to translate, or in a group that is not used, nothing is missing.
                if (field.closest('[hidden]') || (!main?.value && !field.value)) continue;
                total++;
                if (field.value.trim()) filled++;
            }
            const state = filled === 0 ? 'empty' : filled < total ? 'partial' : 'full';
            tab.querySelector('[data-translation-state]').className = icons[state];
            tab.querySelector('[data-translation-text]').textContent = block.dataset[state];
        }
    }

    document.addEventListener('input', event => update(event.target.form));
    document.addEventListener('change', event => update(event.target.form));
    // After record-modals.js and attribute-groups.js have filled in the form.
    document.addEventListener('show.bs.modal', event => update(event.target.querySelector('form')));
})();
