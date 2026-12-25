<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="ah-auth-lead">
    <span class="ah-auth-mark"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
    <h1 id="auth-title"><?= esc(lang('auth.verify_email')) ?></h1>
    <p><?= esc(lang('auth.code_sent_to')) ?> <strong><?= esc((string) session('2fa.email')) ?></strong></p>
</div>
<form
    class="ah-auth-form"
    action="<?= site_url('auth/2-step-code') ?>"
    method="post"
    data-request-error="<?= esc(lang('auth.request_error'), 'attr') ?>"
    x-data="form({ url: '<?= site_url('auth/2-step-code') ?>' })"
    x-on:submit.prevent="submit"
>
    <?= csrf_field() ?>
    <template x-if="globalError">
        <div class="alert alert-danger" x-text="globalError"></div>
    </template>
    <div
        class="alert alert-success"
        role="status"
        x-show="success"
        x-text="success"
        hidden
        x-init="$el.removeAttribute('hidden')"
    ></div>
    <fieldset x-bind:disabled="loading">
        <div class="ah-auth-field">
            <label for="auth-code"><?= esc(lang('auth.verify_email')) ?></label>
            <input
                id="auth-code"
                class="form-control ah-verification-code"
                data-auth-code
                type="text"
                name="code"
                inputmode="numeric"
                autocomplete="one-time-code"
                pattern="[0-9]{6}"
                maxlength="6"
                dir="ltr"
                placeholder="000000"
            >
            <?php for ($digit=1;$digit<=6;$digit++): ?>
                <input type="hidden" name="d<?= $digit ?>">
            <?php endfor ?>
        </div>
        <button type="submit" class="btn btn-primary ah-auth-submit">
            <span
                class="spinner-border spinner-border-sm me-2"
                x-show="loading"
                aria-hidden="true"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></span><?= esc(lang('auth.confirm')) ?>
        </button>
    </fieldset>
</form>
<p class="ah-auth-next"><a href="<?= site_url('auth/login') ?>"><?= esc(lang('auth.return_to_start')) ?></a></p>
<?= $this->endSection() ?>
