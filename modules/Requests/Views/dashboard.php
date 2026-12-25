<?php /** @var string $company @var string $supplier @var int $pending @var array $health @var array $actions @var array $kpis @var array $cards */ ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="ah-dashboard ah-stack">
    <?= view('dashboard/hero', [
        'over' => lang('Requests.portal_over', [$company]),
        'heading' => $supplier,
        'text' => lang($pending > 0 ? 'Requests.portal_pending' : 'Dashboard.nothing_pending', [$pending]),
        'gauge' => $health,
        'actions' => $actions,
    ], ['saveData' => false]) ?>
    <?= view('dashboard/blocks', ['kpis' => $kpis, 'cards' => $cards], ['saveData' => false]) ?>
    <p class="small ah-muted mb-0"><i class="bi bi-shield-lock" aria-hidden="true"></i> <?= esc(lang('Requests.portal_private')) ?></p>
</div>
<?= $this->endSection() ?>
