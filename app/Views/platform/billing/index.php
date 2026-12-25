<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php $url = site_url('admin/companies/' . (int) $company['id']); ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
    <nav class="ah-page-section ms-auto" aria-label="Breadcrumb">
        <ol>
            <li><a href="<?= site_url('admin') ?>"><?= esc(lang('Platform.companies')) ?></a></li>
            <li><a href="<?= $url ?>"><?= esc($company['name']) ?></a></li>
            <li aria-current="page"><?= esc($title) ?></li>
        </ol>
    </nav>
</div>
<?= view('settings/company/partials/billing_table', ['entries' => $entries, 'documentsUrl' => $url . '/billing', 'manageUrl' => $url . '/billing', 'description' => lang('Billing.invoices_help')], ['saveData' => false]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/billing-history.js') ?>?v=3"></script>
<?= $this->endSection() ?>
