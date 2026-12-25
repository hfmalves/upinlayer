<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php
$values = array_merge($plan, session('form') ?: []);
$required = ' <span class="text-danger" aria-hidden="true">*</span>';
?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($plan['name']) ?></h1>
    <nav class="ah-page-section ms-auto" aria-label="Breadcrumb">
        <ol>
            <li><a href="<?= site_url('admin/plans') ?>"><?= esc(lang('Platform.plans')) ?></a></li>
            <li aria-current="page"><?= esc($plan['name']) ?></li>
        </ol>
    </nav>
</div>
<form class="row g-3 align-items-start" method="post" action="<?= site_url('admin/plans/' . $plan['id']) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="col-lg-8">
        <div class="ah-stack">
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Platform.plan')) ?></h2>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-9">
                            <label class="ah-field">
                                <span><?= esc(lang('Platform.name')) . $required ?></span>
                                <input
                                    class="form-control"
                                    name="name"
                                    maxlength="100"
                                    value="<?= esc($values['name'], 'attr') ?>"
                                    aria-required="true"
                                >
                            </label>
                        </div>
                        <div class="col-md-3">
                            <label class="ah-field">
                                <span><?= esc(lang('Platform.currency')) . $required ?></span>
                                <input
                                    class="form-control text-uppercase"
                                    name="currency"
                                    maxlength="3"
                                    value="<?= esc($values['currency'], 'attr') ?>"
                                    aria-required="true"
                                >
                            </label>
                        </div>
                        <?php foreach (['price_monthly', 'price_yearly'] as $field): ?>
                            <div class="col-md-6">
                                <label class="ah-field">
                                    <span><?= esc(lang('Platform.' . $field)) . $required ?></span>
                                    <input
                                        type="number"
                                        class="form-control"
                                        name="<?= $field ?>"
                                        min="0"
                                        max="99999999"
                                        step="0.01"
                                        value="<?= esc($values[$field], 'attr') ?>"
                                        aria-required="true"
                                    >
                                </label>
                            </div>
                        <?php endforeach ?>
                        <div class="col-12">
                            <label class="ah-field">
                                <span><?= esc(lang('Platform.description')) ?></span>
                                <textarea class="form-control" name="description" rows="2" maxlength="500"><?= esc($values['description'] ?? '') ?></textarea>
                            </label>
                        </div>
                    </div>
                </div>
            </section>
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Platform.limits')) ?></h2>
                        <p class="small ah-muted mb-0"><?= esc(lang('Platform.limits_help')) ?></p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach (['max_users', 'max_storage_mb'] as $field): ?>
                            <div class="col-md-6">
                                <label class="ah-field">
                                    <span><?= esc(lang('Platform.' . $field)) . $required ?></span>
                                    <input
                                        type="number"
                                        class="form-control"
                                        name="<?= $field ?>"
                                        min="0"
                                        max="100000000"
                                        step="1"
                                        value="<?= esc($values[$field], 'attr') ?>"
                                        aria-required="true"
                                    >
                                </label>
                            </div>
                        <?php endforeach ?>
                        <?php foreach ($kinds as $kind => ['name' => $name, 'icon' => $icon]): ?>
                            <div class="col-md-6">
                                <label class="ah-field">
                                    <span><i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i> <?= esc($name) ?></span>
                                    <input
                                        type="number"
                                        class="form-control"
                                        name="limits[<?= esc($kind, 'attr') ?>]"
                                        min="0"
                                        max="99999999"
                                        step="1"
                                        value="<?= (int) $limits[$kind] ?>"
                                    >
                                </label>
                            </div>
                        <?php endforeach ?>
                        <?php foreach ($features as $field): ?>
                            <div class="col-md-6">
                                <label class="form-check form-switch mb-0">
                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        role="switch"
                                        name="<?= $field ?>"
                                        value="1"<?= $values[$field] ? ' checked' : '' ?>
                                    >
                                    <span class="form-check-label"><?= esc(lang('Platform.' . $field)) ?></span>
                                </label>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
    <div class="col-lg-4">
        <section class="card ah-card">
            <div class="card-header ah-card-heading">
                <div>
                    <h2><?= esc(lang('Platform.actions')) ?></h2>
                </div>
            </div>
            <div class="card-body ah-stack">
                <div class="d-flex justify-content-between">
                    <span><?= esc(lang('Platform.companies')) ?></span>
                    <a href="<?= site_url('admin') . '?plan=' . (int) $plan['id'] ?>"><?= (int) $companies ?></a>
                </div>
                <div>
                    <label class="form-check form-switch mb-1">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            role="switch"
                            name="is_active"
                            value="1"<?= $values['is_active'] ? ' checked' : '' ?>
                        >
                        <span class="form-check-label"><?= esc(lang('Platform.plan_available')) ?></span>
                    </label>
                    <p class="small ah-muted mb-0"><?= esc(lang('Platform.plan_available_help')) ?></p>
                </div>
                <button class="btn btn-primary w-100">
                    <i class="bi bi-check2" aria-hidden="true"></i> <?= esc(lang('Platform.save')) ?>
                </button>
            </div>
        </section>
    </div>
</form>
<?= $this->endSection() ?>
