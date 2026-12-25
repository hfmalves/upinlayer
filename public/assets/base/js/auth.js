document.addEventListener('alpine:init', () => {
    Alpine.data('twoStepCode', () => ({
        onInput(e, i) {
            const v = e.target.value;

            if (!/^[0-9]$/.test(v)) {
                e.target.value = '';
                return;
            }

            if (i < 6) this.$refs['d' + (i + 1)].focus();
        },

        onBackspace(e, i) {
            if (e.target.value === '' && i > 1) {
                this.$refs['d' + (i - 1)].focus();
            }
        },

        onPaste(e) {
            e.preventDefault();

            const code = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);

            code.split('').forEach((d, i) => {
                if (this.$refs['d' + (i + 1)]) {
                    this.$refs['d' + (i + 1)].value = d;
                }
            });

            this.$refs['d6']?.focus();
        },
    }));
});
window.authLoginSuccess = function (data) {
    if (data.requires_2fa) {
        window.location.href = '/auth/2-step-code';
        return;
    }
    if (data.redirect) {
        window.location.href = data.redirect;
        return;
    }
};
