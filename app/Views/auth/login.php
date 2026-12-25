<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="ah-auth-lead">
    <span class="ah-auth-mark"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i></span>
    <h1 id="auth-title"><?= esc(lang('auth.sign_in_title')) ?></h1>
    <p><?= esc(lang('auth.sign_in_continue')) ?></p>
</div>
<form
    class="ah-auth-form"
    action="<?= site_url('auth/login') ?>"
    method="post"
    data-request-error="<?= esc(lang('auth.request_error'), 'attr') ?>"
    x-data="form({ url: '<?= site_url('auth/login') ?>', success: authLoginSuccess })"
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
        <div class="ah-auth-field">
            <label for="auth-password"><?= esc(lang('auth.password')) ?></label>
            <div class="ah-auth-input ah-auth-input-password">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input
                    id="auth-password"
                    class="form-control"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    x-bind:class="{'is-invalid': errors.password}"
                >
                <button
                    class="btn ah-password-toggle"
                    type="button"
                    aria-controls="auth-password"
                    data-auth-password-toggle
                    data-show-label="<?= esc(lang('auth.show_password'), 'attr') ?>"
                    data-hide-label="<?= esc(lang('auth.hide_password'), 'attr') ?>"
                    aria-label="<?= esc(lang('auth.show_password'), 'attr') ?>"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden"><?= esc(lang('auth.show_password')) ?></span>
                </button>
            </div>
            <div
                class="invalid-feedback d-block"
                x-show="errors.password"
                x-text="errors.password"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></div>
        </div>
        <div class="ah-auth-form-note">
            <a href="<?= site_url('auth/forgot-password') ?>"><?= esc(lang('auth.forgot_password_question')) ?></a>
        </div>
        <button type="submit" class="btn btn-primary ah-auth-submit">
            <span
                class="spinner-border spinner-border-sm me-2"
                x-show="loading"
                aria-hidden="true"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></span><?= esc(lang('auth.sign_in')) ?>
        </button>
    </fieldset>
</form>
<?= $this->endSection() ?>
