<?php /** @var string $title @var list<array> $products @var array $results @var array $titles @var array<string, int> $summary @var bool $can @var CodeIgniter\Pager\Pager $pager */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div id="page-content" data-save-error="<?= esc(lang('Catalog.save_error'), 'attr') ?>">
    <?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true], ['saveData' => false]) ?>
    <div class="row g-3 mb-3">
        <?php foreach ($summary as $key => $total): ?>
            <div class="col-6 col-lg-3">
                <div class="card ah-card h-100">
                    <div class="card-body">
                        <div class="small ah-muted"><?= esc(lang('Passports.summary_' . $key)) ?></div>
                        <div class="h3 mb-0"><?= $total ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <?php if ($can): ?>
        <?= view('Modules\Catalog\Views\actions', ['actions' => [[site_url('passports/readiness/refresh'), lang('Passports.refresh'), 'outline-secondary', 'bi-arrow-clockwise']]], ['saveData' => false]) ?>
    <?php endif ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body p-2">
            <?php foreach ($products as $product): $result = $results[$product['id']]; ?>
                <div class="border-bottom p-2">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <a class="fw-semibold text-break" href="<?= site_url('passports/readiness/' . (int) $product['id']) ?>"><?= esc($product['sku'] . ' · ' . $product['name']) ?></a>
                        <span class="badge text-bg-<?= $result['blocking'] > 0 || !$result['schema'] ? 'danger' : ($result['score'] < 100 ? 'warning' : 'success') ?>"><?= $result['score'] ?>%</span>
                    </div>
                    <?php if (!$result['schema']): ?>
                        <p class="small ah-muted mb-0"><?= esc(lang('Passports.no_schema')) ?></p>
                    <?php else: ?>
                        <div class="small"><?= view('Modules\Passports\Views\gaps', ['gaps' => array_slice($result['gaps'], 0, 3), 'titles' => $titles], ['saveData' => false]) ?></div>
                        <?php if (count($result['gaps']) > 3): ?>
                            <span class="small ah-muted"><?= esc(lang('Passports.more_gaps', [count($result['gaps']) - 3])) ?></span>
                        <?php endif ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            <?php if (!$products): ?>
                <p class="text-center ah-muted py-4 mb-0"><?= esc(lang('Catalog.empty')) ?></p>
            <?php endif ?>
            <?= view('layouts/partials/pager', ['pager' => $pager], ['saveData' => false]) ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=5"></script>
<?= $this->endSection() ?>
