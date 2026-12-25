<?php /** @var string $type @var list<string> $types @var array $draft @var list<string> $missing @var int|null $current @var int|null $accepted */ $first = array_key_first($draft); ?>
<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<nav class="nav nav-pills mb-3" aria-label="<?= esc($title, 'attr') ?>">
    <?php foreach ($types as $name): ?>
        <a class="nav-link<?= $name === $type ? ' active' : '' ?>" href="<?= site_url('admin/legal/' . $name) ?>"<?= $name === $type ? ' aria-current="page"' : '' ?>><?= esc(lang('Legal.' . $name)) ?></a>
    <?php endforeach ?>
</nav>
<form class="row g-3 align-items-start" method="post" action="<?= site_url('admin/legal/' . $type) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="col-lg-8">
        <section class="card ah-card w-100">
            <div class="card-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <?php foreach ($draft as $locale => $row): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link<?= $locale === $first ? ' active' : '' ?>" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#legal-<?= esc($locale, 'attr') ?>" aria-controls="legal-<?= esc($locale, 'attr') ?>" aria-selected="<?= $locale === $first ? 'true' : 'false' ?>">
                                <?= esc(lang('auth.languages.' . $locale)) ?><?= trim($row['body']) === '' ? ' ·' : '' ?>
                            </button>
                        </li>
                    <?php endforeach ?>
                </ul>
                <div class="tab-content">
                    <?php foreach ($draft as $locale => $row): ?>
                        <div class="tab-pane<?= $locale === $first ? ' show active' : '' ?>" id="legal-<?= esc($locale, 'attr') ?>" role="tabpanel">
                            <label class="ah-field mb-3 w-100">
                                <span><?= esc(lang('Legal.document_title')) ?></span>
                                <input class="form-control" name="title[<?= esc($locale, 'attr') ?>]" maxlength="190" value="<?= esc($row['title'], 'attr') ?>">
                            </label>
                            <label class="ah-field w-100">
                                <span><?= esc(lang('Legal.text')) ?></span>
                                <textarea class="form-control" name="body[<?= esc($locale, 'attr') ?>]" rows="26"><?= esc($row['body']) ?></textarea>
                            </label>
                        </div>
                    <?php endforeach ?>
                </div>
                <p class="small ah-muted mt-2 mb-0"><?= esc(lang('Legal.format_help')) ?></p>
            </div>
            <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                <button class="btn btn-outline-secondary" name="publish" value="0"><?= esc(lang('Legal.save')) ?></button>
                <button class="btn btn-primary" name="publish" value="1"><?= esc(lang('Legal.publish')) ?></button>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= esc(lang('Legal.lawyer')) ?></div>
        <section class="card ah-card">
            <div class="card-body">
                <h2 class="h5"><?= esc(lang('Legal.state')) ?></h2>
                <p>
                    <?php if ($current === null): ?>
                        <?= esc(lang('Legal.never_published')) ?>
                    <?php else: ?>
                        <a href="<?= site_url('legal/' . $type) ?>" target="_blank" rel="noopener"><?= esc(lang('Legal.public_version', [$current])) ?></a>
                    <?php endif ?>
                </p>
                <?php if ($accepted !== null): ?><p><?= esc(lang('Legal.accepted_by', [$accepted])) ?></p><?php endif ?>
                <h3 class="h6"><?= esc(lang('Legal.missing')) ?></h3>
                <?php if ($missing === []): ?>
                    <p class="text-success mb-0"><?= esc(lang('Legal.ready')) ?></p>
                <?php else: ?>
                    <ul class="small mb-0 ps-3">
                        <?php foreach ($missing as $text): ?><li><?= esc($text) ?></li><?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
        </section>
    </div>
</form>
<?= $this->endSection() ?>
