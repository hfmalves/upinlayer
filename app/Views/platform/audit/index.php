<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<?= view('layouts/partials/audit_log', ['logs' => $logs, 'pager' => $pager, 'filters' => $filters, 'action' => site_url('admin/audit'), 'companies' => $companies], ['saveData' => false]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/audit.js') ?>?v=2"></script>
<?= $this->endSection() ?>
