document.addEventListener('alpine:init', () => {
    Alpine.data('form', (config = {}) => ({
        url: config.url,
        method: config.method || 'POST',
        errors: {},
        success: null,
        loading: false,
        globalError: null,
        async submit() {
            if (this.loading) return;
            this.loading = true;
            this.errors = {};
            this.globalError = null;
            this.success = null;
            try {
                const payload = Object.fromEntries(new FormData(this.$el).entries());

                const res = await fetch(this.url, {
                    method: this.method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                const token = res.headers.get('X-CSRF-TOKEN');
                const tokenField = this.$el.querySelector('input[name="csrf_test_name"]');
                if (token && tokenField) tokenField.value = token;
                let data = {};
                try {
                    data = await res.json();
                } catch (e) {
                    console.error('Response is not JSON');
                }
                // The page was open for too long: load it again with a new token.
                if (res.status === 403 && !data.error) {
                    window.location.reload();
                    return;
                }
                if (res.ok && data.message) {
                    this.success = data.message;
                }
                if (data.errors) {
                    this.errors = data.errors;
                    return;
                }
                if (!res.ok) {
                    this.globalError = data.error || this.$el.dataset.requestError;
                    return;
                }
                if (config.success) {
                    config.success(data);
                }
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (config.modal) {
                    const modalEl = document.querySelector(config.modal);
                    if (modalEl) {
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                    }
                }
                if (data.message) {
                    showToast(data.message, data.type || 'success');
                }
            } catch (e) {
                console.error(e);
                this.globalError = this.$el.dataset.requestError;
            } finally {
                this.loading = false;
            }
        },
    }));
});
function showToast(message, type = 'success') {
    const container = document.querySelector('.toast-container');
    if (!container) return;

    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center text-bg-${type} border-0 mb-2`;
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');

    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    toastEl.querySelector('.toast-body').textContent = String(message || '');
    container.appendChild(toastEl);
    const bsToast = new bootstrap.Toast(toastEl, { delay: 4000 });
    bsToast.show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}
