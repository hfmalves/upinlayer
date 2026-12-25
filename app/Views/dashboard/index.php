<?php /** @var string $name @var array|null $health @var array $actions @var array $kpis @var int $pending @var array $cards */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/base/css/dashboard.css') ?>?v=4">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="ah-dashboard ah-stack">
    <?= view('dashboard/hero', [
        'over' => platform_date(date('Y-m-d')),
        'heading' => lang('Dashboard.hello', [$name]),
        'text' => lang($pending > 0 ? 'Dashboard.pending' : 'Dashboard.nothing_pending', [$pending]),
        'gauge' => $health,
        'actions' => $actions,
    ], ['saveData' => false]) ?>
    <?= !empty($setup) ? view('dashboard/setup', ['setup' => $setup], ['saveData' => false]) : '' ?>
    <?= view('dashboard/blocks', ['kpis' => $kpis, 'cards' => $cards], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/apexcharts/dist/apexcharts.min.js') ?>"></script>
<script src="<?= base_url('assets/base/js/dashboard.js') ?>?v=1"></script>
<?= $this->endSection() ?>
