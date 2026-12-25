<?php /** @var string $title @var string $search @var array $table @var array|null $parent */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div id="page-content" data-save-error="<?= esc(lang('Catalog.save_error'), 'attr') ?>">
    <?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true] + ($parent ? ['parent' => $parent] : []), ['saveData' => false]) ?>
    <?= $notice ?? '' ?>
    <form method="get" action="<?= $table['url'] ?>" class="d-flex gap-2 mb-3" role="search">
        <input
            type="search"
            class="form-control"
            style="max-width: 20rem"
            name="q"
            value="<?= esc($search, 'attr') ?>"
            maxlength="100"
            placeholder="<?= esc(lang('Catalog.search'), 'attr') ?>"
            aria-label="<?= esc(lang('Catalog.search'), 'attr') ?>"
        >
        <button class="btn btn-outline-secondary"><?= esc(lang('Catalog.search')) ?></button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-link" href="<?= $table['url'] ?>"><?= esc(lang('Catalog.clear')) ?></a>
        <?php endif ?>
    </form>
    <?= view('Modules\Catalog\Views\table', $table, ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/record-modals.js') ?>?v=1"></script>
<script src="<?= base_url('assets/base/js/attribute-groups.js') ?>?v=2"></script>
<script src="<?= base_url('assets/base/js/translations.js') ?>?v=1"></script>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=4"></script>
<?= $this->endSection() ?>
