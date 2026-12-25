<?php
/** Buttons that choose the language of the translations. @var string $id Start of the ids of the panels @var list<string> $locales @var bool $state Shows what is translated */
$flags = ['pt' => 'pt', 'en' => 'us', 'es' => 'es', 'fr' => 'fr', 'it' => 'it', 'ch' => 'cn'];
?>
<div class="nav nav-pills flex-wrap gap-1 mb-3" role="tablist" aria-label="<?= esc(lang('Catalog.translations'), 'attr') ?>">
    <?php foreach ($locales as $i => $locale): ?>
        <button
            type="button"
            class="nav-link d-inline-flex align-items-center gap-2 px-2 py-1<?= $i === 0 ? ' active' : '' ?>"
            id="<?= "{$id}-{$locale}" ?>-tab"
            data-bs-toggle="pill"
            data-bs-target="#<?= "{$id}-{$locale}" ?>"
            role="tab"
            aria-controls="<?= "{$id}-{$locale}" ?>"
            aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
        >
            <img src="<?= base_url('vendor/flag-icons/flags/4x3/' . ($flags[$locale] ?? 'xx') . '.svg') ?>" width="20" height="15" class="rounded-1" alt="">
            <bdi><?= esc(lang('auth.languages.' . $locale)) ?></bdi>
            <?php if ($state): ?>
                <i class="bi bi-circle opacity-50" data-translation-state aria-hidden="true"></i>
                <span class="visually-hidden" data-translation-text></span>
            <?php endif ?>
        </button>
    <?php endforeach ?>
</div>
