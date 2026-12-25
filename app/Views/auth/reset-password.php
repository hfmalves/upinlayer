<?php
/**
 * Used by the company users and, with their own addresses, by the platform administrators.
 * @var string $token
 */
$action ??= site_url('auth/reset-password');
$loginUrl ??= site_url('auth/login');
?>
<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="ah-auth-lead">
    <span class="ah-auth-mark"><i class="bi bi-lock" aria-hidden="true"></i></span>
    <h1 id="auth-title"><?= esc(lang('auth.reset_password')) ?></h1>
    <p><?= esc(lang('auth.reset_password_description')) ?></p>
</div>
<form
    class="ah-auth-form"
    action="<?= $action ?>"
    method="post"
    data-request-error="<?= esc(lang('auth.request_error'), 'attr') ?>"
    x-data="form({ url: '<?= $action ?>' })"
    x-on:submit.prevent="submit"
>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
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
            <label for="auth-password"><?= esc(lang('auth.new_password')) ?></label>
            <div class="ah-auth-input ah-auth-input-password">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input
                    id="auth-password"
                    class="form-control"
                    type="password"
                    name="password"
                    autocomplete="new-password"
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
            <small class="d-block mt-1 text-body-secondary" x-show="!errors.password">
                <?= esc(lang('auth.password_rule')) ?>
            </small>
            <div
                class="invalid-feedback d-block"
                x-show="errors.password"
                x-text="errors.password"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></div>
        </div>
        <div class="ah-auth-field">
            <label for="auth-password-confirm"><?= esc(lang('auth.confirm_password')) ?></label>
            <div class="ah-auth-input ah-auth-input-password">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input
                    id="auth-password-confirm"
                    class="form-control"
                    type="password"
                    name="password_confirm"
                    autocomplete="new-password"
                    x-bind:class="{'is-invalid': errors.password_confirm}"
                >
                <button
                    class="btn ah-password-toggle"
                    type="button"
                    aria-controls="auth-password-confirm"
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
                x-show="errors.password_confirm"
                x-text="errors.password_confirm"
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
            ></span><?= esc(lang('auth.update_password')) ?>
        </button>
    </fieldset>
</form>
<p class="ah-auth-next"><a href="<?= $loginUrl ?>"><?= esc(lang('auth.sign_in_title')) ?></a></p>
<?= $this->endSection() ?>
