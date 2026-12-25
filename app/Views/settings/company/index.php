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
$canEdit = auth_can('settings.company.update');
$values = $company;
foreach ($values as $name => $value) {
    $values[$name] = old($name, $value);
}
?>
<?= view('layouts/partials/page_heading', ['heading' => lang('Admin/Settings.company_title')], ['saveData' => false]) ?>
<form
    id="company-form"
    method="post"
    action="<?= site_url('settings/company/update') ?>"
    enctype="multipart/form-data"
    novalidate
    data-save-error="<?= esc(lang('Admin/Settings.company_save_error'), 'attr') ?>"
    data-logo-error="<?= esc(lang('Admin/Settings.logo_upload_error'), 'attr') ?>"
>
    <?= csrf_field() ?>
    <fieldset<?= $canEdit ? '' : ' disabled' ?>>
        <div class="row g-3 align-items-start">
            <div class="col-lg-8">
                <div class="ah-stack">
                    <?= view('settings/company/partials/fields', ['values' => $values, 'identity' => false], ['saveData' => false]) ?>
                </div>
            </div>
            <div class="col-lg-4">
                <section class="card ah-card">
                    <div class="card-header ah-card-heading">
                        <div>
                            <h2><?= esc(lang('Admin/Settings.logo')) ?></h2>
                        </div>
                    </div>
                    <div class="card-body">
                        <input
                            type="file"
                            name="logo_file"
                            class="d-none"
                            accept="image/jpeg,image/png,image/webp"
                            data-logo-input
                        >
                        <button
                            type="button"
                            class="btn border rounded-3 bg-body-tertiary w-100 d-flex flex-column align-items-center justify-content-center gap-2 p-3"
                            style="min-height: 12rem"
                            data-logo-pick
                        >
                            <img
                                src="<?= esc($logoUrl, 'attr') ?>"
                                alt="<?= esc(lang('Admin/Settings.logo'), 'attr') ?>"
                                class="mw-100 object-fit-contain"
                                style="max-height: 9rem"
                                data-logo-preview<?= $logoUrl === '' ? ' hidden' : '' ?>
                            >
                            <i
                                class="bi bi-image fs-1 text-primary"
                                aria-hidden="true"
                                data-logo-placeholder<?= $logoUrl !== '' ? ' hidden' : '' ?>
                            ></i>
                            <small class="ah-muted fw-normal"><?= esc(lang('Admin/Settings.logo_choose')) ?></small>
                        </button>
                        <small class="ah-muted d-block mt-2"><?= esc(lang('Admin/Settings.logo_upload_help')) ?></small>
                        <small class="text-danger d-block mt-1" role="alert" data-logo-message hidden></small>
                        <?php if ($canEdit): ?>
                            <button type="submit" class="btn btn-primary w-100 mt-3" data-company-save>
                                <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('Admin/Settings.save_changes')) ?>
                            </button>
                        <?php endif ?>
                    </div>
                </section>
            </div>
        </div>
    </fieldset>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/company.js') ?>?v=2"></script>
<?= $this->endSection() ?>
