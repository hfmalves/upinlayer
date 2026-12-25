<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php $values = array_merge($admin, session('form') ?: []); ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<form class="row g-3 align-items-start" method="post" action="<?= site_url('admin/account') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="col-lg-8">
        <section class="card ah-card">
            <div class="card-header ah-card-heading">
                <div>
                    <h2><?= esc(lang('Account.your_details')) ?></h2>
                    <p class="small ah-muted mb-0"><?= esc(lang('Admins.account_help')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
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
                            <input type="email" class="form-control" value="<?= esc($admin['email'], 'attr') ?>" disabled>
                        </label>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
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
        <form class="modal-content" method="post" action="<?= site_url('admin/account/password') ?>" novalidate>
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
<?= $this->endSection() ?>
