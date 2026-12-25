<?php /** Pages for people without an account. @var string $title @var string $company */ ?>
<!doctype html>
<html lang="<?= esc(service('request')->getLocale(), 'attr') ?>" dir="ltr" data-bs-theme="light"<?= brand_attributes() ?>>
    <head>
        <?= $this->include('layouts/partials/auth_head') ?>
        <?= $this->renderSection('head') ?>
    </head>
    <body class="bg-body-tertiary">
        <header class="bg-body border-bottom">
            <div class="container d-flex justify-content-between align-items-center gap-3 py-3" style="max-width: 60rem">
                <strong class="text-break"><?= esc($company) ?></strong>
                <nav class="small d-flex flex-wrap gap-2" aria-label="<?= esc(lang('Common.language'), 'attr') ?>">
                    <?php foreach (config(\Config\App::class)->supportedLocales as $locale): ?>
                        <a
                            class="<?= service('request')->getLocale() === $locale ? 'fw-bold' : '' ?>"
                            href="<?= esc(current_url() . '?lang=' . $locale, 'attr') ?>"
                            hreflang="<?= esc($locale, 'attr') ?>"
                        ><?= esc(strtoupper($locale)) ?></a>
                    <?php endforeach ?>
                </nav>
            </div>
        </header>
        <main class="container py-4" style="max-width: 60rem"><?= $this->renderSection('content') ?></main>
        <footer class="d-flex flex-wrap justify-content-center gap-3 small py-3"><?= $this->include('layouts/partials/legal_links') ?></footer>
    </body>
</html>
