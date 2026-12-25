<?php /** @var list<array> $steps @var bool $hidden */ $done = count(array_filter($steps, static fn (array $step): bool => $step['done'] || $step['skipped'])); $current = null; ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div id="page-content">
    <?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true], ['saveData' => false]) ?>
    <p class="ah-muted"><?= esc(lang('Setup.intro')) ?> <?= esc(lang('Setup.progress', [$done, count($steps)])) ?></p>
    <ol class="list-unstyled d-flex flex-column gap-2">
        <?php foreach ($steps as $i => $step): ?>
            <?php $open = !$step['done'] && !$step['skipped']; $next = $open && $current === null; $current ??= $open ? $i : null; ?>
            <li class="card ah-card w-100<?= $next ? ' border-primary' : '' ?>">
                <div class="card-body d-flex flex-wrap align-items-center gap-3 py-3">
                    <span class="ah-avatar <?= $step['done'] ? 'ah-avatar-green' : 'ah-avatar-blue' ?> flex-shrink-0" aria-hidden="true"><i class="bi <?= $step['done'] ? 'bi-check-lg' : $step['icon'] ?>"></i></span>
                    <div class="flex-grow-1" style="min-width: 12rem">
                        <strong><?= $i + 1 ?>. <?= esc($step['title']) ?></strong>
                        <?php if ($step['done']): ?>
                            <span class="badge text-bg-success"><?= esc(lang('Setup.done')) ?></span>
                        <?php elseif ($step['skipped']): ?>
                            <span class="badge text-bg-secondary"><?= esc(lang('Setup.skipped')) ?></span>
                        <?php endif ?>
                        <p class="mb-0 ah-muted"><?= esc($step['help']) ?></p>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if (!$step['done']): ?>
                            <form method="post" action="<?= site_url('setup/skip') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="step" value="<?= esc($step['key'], 'attr') ?>">
                                <input type="hidden" name="skip" value="<?= $step['skipped'] ? '0' : '1' ?>">
                                <button class="btn btn-link"><?= esc(lang($step['skipped'] ? 'Setup.need' : 'Setup.skip')) ?></button>
                            </form>
                        <?php endif ?>
                        <a class="btn btn-<?= $next ? 'primary' : 'outline-secondary' ?>" href="<?= esc($step['url'], 'attr') ?>"><?= esc(lang($step['done'] ? 'Setup.open' : 'Setup.start')) ?></a>
                    </div>
                </div>
            </li>
        <?php endforeach ?>
    </ol>
    <form method="post" action="<?= site_url('setup/hide') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="hidden" value="<?= $hidden ? '0' : '1' ?>">
        <button class="btn btn-outline-secondary"><?= esc(lang($hidden ? 'Setup.show' : 'Setup.hide')) ?></button>
    </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=5"></script>
<?= $this->endSection() ?>
