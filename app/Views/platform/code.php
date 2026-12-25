<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="ah-auth-lead">
    <span class="ah-auth-mark"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
    <h1 id="auth-title"><?= esc(lang('auth.verify_email')) ?></h1>
    <p><?= esc(lang('auth.code_sent_to')) ?> <strong><?= esc($email) ?></strong></p>
</div>
<form
    class="ah-auth-form"
    action="<?= site_url('admin/code') ?>"
    method="post"
    novalidate
    data-request-error="<?= esc(lang('auth.request_error'), 'attr') ?>"
    x-data="form({ url: '<?= site_url('admin/code') ?>' })"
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
            <label for="admin-code"><?= esc(lang('auth.verify_email')) ?></label>
            <input
                id="admin-code"
                class="form-control ah-verification-code"
                data-auth-code
                type="text"
                name="code"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                dir="ltr"
                placeholder="000000"
                aria-required="true"
                x-bind:class="{'is-invalid': errors.code}"
                autofocus
            >
            <div
                class="invalid-feedback d-block"
                x-show="errors.code"
                x-text="errors.code"
                hidden
                x-init="$el.removeAttribute('hidden')"
            ></div>
        </div>
        <button type="submit" class="btn btn-primary ah-auth-submit"><?= esc(lang('auth.confirm')) ?></button>
    </fieldset>
</form>
<p class="ah-auth-next">
    <a href="<?= site_url('admin/login') ?>"><?= esc(lang('auth.return_to_start')) ?></a>
</p>
<?= $this->endSection() ?>
