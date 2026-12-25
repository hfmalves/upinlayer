<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$values = array_merge($user, session('form') ?: []);
$twoFactor = (bool) $user['two_factor_enabled'];
?>
<div id="page-content" data-save-error="<?= esc(lang('Account.save_error'), 'attr') ?>">
    <?= view('layouts/partials/page_heading', ['heading' => $title], ['saveData' => false]) ?>
    <form class="row g-3 align-items-start" method="post" action="<?= site_url('account') ?>" novalidate>
        <?= csrf_field() ?>
        <div class="col-lg-8">
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Account.your_details')) ?></h2>
                        <p class="small ah-muted mb-0"><?= esc(lang('Account.profile_help')) ?></p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="ah-field">
                                <span><?= esc(lang('Account.name')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                                <input
                                    class="form-control"
                                    name="name"
                                    maxlength="150"
                                    autocomplete="name"
                                    value="<?= esc($values['name'], 'attr') ?>"
                                    aria-required="true"
                                >
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="ah-field">
                                <span><?= esc(lang('Account.email')) ?></span>
                                <input
                                    type="email"
                                    class="form-control"
                                    value="<?= esc($user['email'], 'attr') ?>"
                                    disabled
                                >
                            </label>
                            <small class="ah-muted"><?= esc(lang('Account.email_help')) ?></small>
                        </div>
                        <div class="col-md-6">
                            <label class="ah-field">
                                <span><?= esc(lang('Account.phone')) ?></span>
                                <input
                                    type="tel"
                                    class="form-control"
                                    name="phone"
                                    maxlength="50"
                                    autocomplete="tel"
                                    value="<?= esc($values['phone'] ?? '', 'attr') ?>"
                                >
                            </label>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <div class="ah-stack">
                <section class="card ah-card">
                    <div class="card-body">
                        <button class="btn btn-primary w-100">
                            <i class="bi bi-check2" aria-hidden="true"></i> <?= esc(lang('Account.save')) ?>
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline-secondary w-100 mt-2"
                            data-bs-toggle="modal"
                            data-bs-target="#password-modal"
                        >
                            <i class="bi bi-shield-check" aria-hidden="true"></i> <?= esc(lang('Account.change_password')) ?>
                        </button>
                    </div>
                </section>
                <section class="card ah-card">
                    <div class="card-header ah-card-heading">
                        <div>
                            <h2><?= esc(lang('Account.two_factor')) ?></h2>
                            <p class="small ah-muted mb-0"><?= esc(lang('Account.two_factor_help')) ?></p>
                        </div>
                    </div>
                    <div class="card-body">
                        <span class="badge rounded-pill ah-tag ah-tag-<?= $twoFactor ? 'success' : 'warning' ?> w-100 text-center justify-content-center"><?= esc(lang('Account.two_factor_' . ($twoFactor ? 'on' : 'off'))) ?></span>
                        <button
                            type="button"
                            class="btn btn-<?= $twoFactor ? 'outline-secondary' : 'primary' ?> w-100 mt-2"
                            data-bs-toggle="modal"
                            data-bs-target="#two-factor-modal"
                        >
                            <i class="bi bi-key" aria-hidden="true"></i> <?= esc(lang('Account.' . ($twoFactor ? 'turn_off' : 'turn_on'))) ?>
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </form>
    <div
        class="modal fade"
        id="password-modal"
        data-open-hash="#password"
        data-clear-on-close
        tabindex="-1"
        aria-labelledby="password-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= site_url('account/password') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="password-title"><?= esc(lang('Account.change_password')) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Shell.close'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <p class="small ah-muted mb-0"><?= esc(lang('Account.password_help')) ?></p>
                    <?php foreach (['current_password' => ['current_password', 'current-password'], 'password' => ['new_password', 'new-password'], 'password_confirm' => ['repeat_password', 'new-password']] as $name => [$label, $autocomplete]): ?>
                        <label class="ah-field">
                            <span><?= esc(lang('Account.' . $label)) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                            <input
                                type="password"
                                class="form-control"
                                name="<?= $name ?>"
                                autocomplete="<?= $autocomplete ?>"
                                aria-required="true"
                            >
                        </label>
                    <?php endforeach ?>
                    <small class="ah-muted"><?= esc(lang('auth.password_rule')) ?></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Account.cancel')) ?>
                    </button>
                    <button class="btn btn-primary"><?= esc(lang('Account.change_password')) ?></button>
                </div>
            </form>
        </div>
    </div>
    <div
        class="modal fade"
        id="two-factor-modal"
        data-clear-on-close
        tabindex="-1"
        aria-labelledby="two-factor-modal-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= site_url('account/two-factor/' . ($twoFactor ? 'off' : 'code')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="two-factor-modal-title"><?= esc(lang('Account.two_factor')) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Shell.close'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <p class="mb-0"><?= esc(lang('Account.' . ($twoFactor ? 'turn_off_help' : 'turn_on_help'), [$user['email']])) ?></p>
                    <label class="ah-field">
                        <span><?= esc(lang('Account.current_password')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                        <input
                            type="password"
                            class="form-control"
                            name="current_password"
                            autocomplete="current-password"
                            aria-required="true"
                        >
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Account.cancel')) ?>
                    </button>
                    <button class="btn btn-primary"><?= esc(lang('Account.' . ($twoFactor ? 'turn_off' : 'send_code'))) ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php if (!$twoFactor): ?>
        <div
            class="modal fade"
            id="two-factor-code-modal"
            data-open-hash="#code"
            data-clear-on-close
            tabindex="-1"
            aria-labelledby="two-factor-code-modal-title"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="post" action="<?= site_url('account/two-factor/on') ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="two-factor-code-modal-title"><?= esc(lang('Account.two_factor')) ?></h2>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="<?= esc(lang('Shell.close'), 'attr') ?>"
                        >
                        </button>
                    </div>
                    <div class="modal-body ah-stack">
                        <p class="mb-0"><?= esc(lang('Account.code_help')) ?></p>
                        <label class="ah-field">
                            <span><?= esc(lang('Account.code')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                            <input
                                class="form-control"
                                name="code"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="6"
                                dir="ltr"
                                placeholder="000000"
                                aria-required="true"
                            >
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            <?= esc(lang('Account.cancel')) ?>
                        </button>
                        <button class="btn btn-primary"><?= esc(lang('Account.turn_on')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=5"></script>
<?= $this->endSection() ?>
