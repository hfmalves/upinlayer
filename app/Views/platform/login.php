<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="ah-auth-lead">
    <span class="ah-auth-mark"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
    <h1 id="auth-title"><?= esc(lang('Platform.login_title')) ?></h1>
    <p><?= esc(lang('Platform.login_help')) ?></p>
</div>
<form
    class="ah-auth-form"
    action="<?= site_url('admin/login') ?>"
    method="post"
    novalidate
    data-request-error="<?= esc(lang('auth.request_error'), 'attr') ?>"
    x-data="form({ url: '<?= site_url('admin/login') ?>' })"
    x-on:submit.prevent="submit"
>
    <?= csrf_field() ?>
    <?php if (session('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
    <?php endif ?>
    <template x-if="globalError">
        <div class="alert alert-danger" role="alert" x-text="globalError"></div>
    </template>
    <fieldset x-bind:disabled="loading">
        <div class="ah-auth-field">
            <label for="admin-email"><?= esc(lang('auth.email')) ?></label>
            <div class="ah-auth-input">
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <input
                    id="admin-email"
                    class="form-control"
                    type="email"
                    name="email"
                    value="<?= esc(session('email') ?? '', 'attr') ?>"
                    autocomplete="username"
                    aria-required="true"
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
            <label for="admin-password"><?= esc(lang('auth.password')) ?></label>
            <div class="ah-auth-input ah-auth-input-password">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input
                    id="admin-password"
                    class="form-control"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    aria-required="true"
                    x-bind:class="{'is-invalid': errors.password}"
                >
                <button
                    class="btn ah-password-toggle"
                    type="button"
                    aria-controls="admin-password"
                    data-auth-password-toggle
                    data-show-label="<?= esc(lang('auth.show_password'), 'attr') ?>"
                    data-hide-label="<?= esc(lang('auth.hide_password'), 'attr') ?>"
                    aria-label="<?= esc(lang('auth.show_password'), 'attr') ?>"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" aria-hidden="true"></i>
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
        <button type="submit" class="btn btn-primary ah-auth-submit"><?= esc(lang('auth.sign_in')) ?></button>
    </fieldset>
</form>
<?= $this->endSection() ?>
