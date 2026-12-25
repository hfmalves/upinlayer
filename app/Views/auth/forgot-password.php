<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="ah-auth-lead">
    <span class="ah-auth-mark"><i class="bi bi-key" aria-hidden="true"></i></span>
    <h1 id="auth-title"><?= esc(lang('auth.recover_password')) ?></h1>
    <p><?= esc(lang('auth.recover_password_description')) ?></p>
</div>
<form
    class="ah-auth-form"
    action="<?= site_url('auth/forgot-password') ?>"
    method="post"
    data-request-error="<?= esc(lang('auth.request_error'), 'attr') ?>"
    x-data="form({ url: '<?= site_url('auth/forgot-password') ?>' })"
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
            <label for="auth-email"><?= esc(lang('auth.email')) ?></label>
            <div class="ah-auth-input">
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <input
                    id="auth-email"
                    class="form-control"
                    type="email"
                    name="email"
                    autocomplete="email"
                    x-bind:class="{'is-invalid': errors.email}"
                >
            </div>
            <div
                class="invalid-feedback d-block"
                x-show="errors.email"
                x-text="errors.email"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></div>
        </div>
        <button type="submit" class="btn btn-primary ah-auth-submit">
            <span
                class="spinner-border spinner-border-sm me-2"
                x-show="loading"
                aria-hidden="true"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></span><?= esc(lang('auth.recover')) ?>
        </button>
    </fieldset>
</form>
<p class="ah-auth-next"><a href="<?= site_url('auth/login') ?>"><?= esc(lang('auth.sign_in_here')) ?></a></p>
<?= $this->endSection() ?>
