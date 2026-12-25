<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => $title], ['saveData' => false]) ?>
<?= view('layouts/partials/audit_log', ['logs' => $logs, 'pager' => $pager, 'filters' => $filters, 'action' => site_url('settings/audit'), 'companies' => null], ['saveData' => false]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/audit.js') ?>?v=2"></script>
<?= $this->endSection() ?>
