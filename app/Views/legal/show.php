<?php /** @var array $document @var bool $translated @var bool $canAccept */ ?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= $this->include('layouts/partials/flash_toasts') ?>
<h1 class="h3"><?= esc($document['title']) ?></h1>
<p class="text-body-secondary small"><?= esc(lang('Legal.version', [$document['version'], platform_date($document['published_at'])])) ?></p>
<?php if (!$translated): ?>
    <div class="alert alert-info"><?= esc(lang('Legal.not_translated', [lang('auth.languages.' . $document['locale'])])) ?></div>
<?php endif ?>
<article class="card border-0 shadow-sm">
    <div class="card-body p-4 text-break" lang="<?= esc($document['locale'], 'attr') ?>"><?= \App\Services\Legal\LegalDocuments::html($document['body']) ?></div>
</article>
<?php if ($canAccept): ?>
    <form class="card border-0 shadow-sm mt-3" method="post" action="<?= site_url('legal/' . $document['type'] . '/accept') ?>">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="version" value="<?= (int) $document['version'] ?>">
            <span><?= esc(lang('Legal.accept_help')) ?></span>
            <button class="btn btn-primary"><?= esc(lang('Legal.accept')) ?></button>
        </div>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
