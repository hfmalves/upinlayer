// Shows the total while the invoice is typed. The server calculates it again when saving.
(() => {
    const form = document.querySelector('[data-invoice-form]');
    if (!form) return;
    const total = form.querySelector('[data-invoice-total]');
    const field = name => form.elements.namedItem(name);

    function show() {
        const subtotal = Number(field('subtotal').value);
        const tax = Math.round(subtotal * Number(field('tax_rate').value)) / 100;
        const currency = field('plan_id').selectedOptions[0]?.dataset.currency || 'EUR';
        const value = new Intl.NumberFormat(document.documentElement.lang === 'ch' ? 'zh-CN' : document.documentElement.lang, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(subtotal + tax);
        total.textContent = `${value} ${currency}`;
    }

    form.addEventListener('input', show);
    show();
})();
