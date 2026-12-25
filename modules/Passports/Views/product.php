<?php /** @var string $title @var array $product @var array $result @var array $titles @var list<array> $suppliers */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div id="page-content" data-save-error="<?= esc(lang('Catalog.save_error'), 'attr') ?>">
    <?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true, 'parent' => [site_url('passports/readiness'), lang('Passports.readiness')]], ['saveData' => false]) ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body">
            <p class="h3"><?= $result['score'] ?>%</p>
            <p class="ah-muted">
                <?= esc($result['schema'] ? lang('Passports.compared', [$result['schema']['name'], $result['schema']['version']]) : lang('Passports.no_schema')) ?>
            </p>
            <?= view('Modules\Passports\Views\gaps', ['gaps' => $result['gaps'], 'titles' => $titles], ['saveData' => false]) ?>
            <?php if ($result['schema'] && !$result['gaps']): ?>
                <p class="text-success mb-0"><?= esc(lang('Passports.complete')) ?></p>
            <?php endif ?>
        </div>
        <?php if (auth_can('catalog.products.view')): ?>
            <div class="card-footer"><a href="<?= site_url('catalog/products/' . (int) $product['id']) ?>"><?= esc(lang('Passports.open_product')) ?></a></div>
        <?php endif ?>
    </section>
    <?php if ($suppliers && $result['gaps']): ?>
        <form class="card ah-card w-100 mb-3" method="post" action="<?= site_url('passports/readiness/' . (int) $product['id'] . '/request') ?>" novalidate>
            <div class="card-body d-flex flex-wrap align-items-end gap-2">
                <?= csrf_field() ?>
                <label class="ah-field flex-grow-1">
                    <span><?= esc(lang('Passports.ask_supplier')) ?></span>
                    <select class="form-select" name="supplier_id">
                        <option value=""><?= esc(lang('Catalog.choose')) ?></option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= (int) $supplier['id'] ?>"><?= esc($supplier['legal_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <button class="btn btn-primary"><?= esc(lang('Passports.prepare_request')) ?></button>
            </div>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=5"></script>
<?= $this->endSection() ?>
