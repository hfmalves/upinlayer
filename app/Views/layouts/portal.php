<?php /** Dashboards for people without an account, with the look of the application. @var string $title @var string $company */ ?>
<!doctype html>
<html lang="<?= esc(service('request')->getLocale(), 'attr') ?>" dir="ltr" data-bs-theme="light"<?= brand_attributes() ?>>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <base href="<?= base_url() ?>">
        <meta name="robots" content="noindex, nofollow">
        <title><?= esc($title) ?> · <?= esc($company) ?></title>
        <link rel="icon" href="<?= base_url(brand()->favicon) ?>">
        <link id="bootstrap-theme" rel="stylesheet" href="<?= base_url('vendor/bootstrap/dist/css/bootstrap.min.css') ?>">
        <?= $this->include('layouts/partials/appearance') ?>
        <link rel="stylesheet" href="<?= base_url('vendor/bootstrap-icons/font/bootstrap-icons.min.css') ?>">
        <link rel="stylesheet" href="<?= base_url('vendor/dm-sans/index.css') ?>">
        <link rel="stylesheet" href="<?= base_url('dist/css/admin.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/base/css/app.css') ?>?v=1">
        <link rel="stylesheet" href="<?= base_url('assets/base/css/dashboard.css') ?>?v=4">
    </head>
    <body>
        <header class="dash-portal-bar">
            <strong class="text-break"><i class="bi bi-building" aria-hidden="true"></i> <?= esc($company) ?></strong>
            <nav aria-label="<?= esc(lang('Common.language'), 'attr') ?>">
                <?php foreach (config(\Config\App::class)->supportedLocales as $locale): ?>
                    <a
                        href="<?= esc(current_url() . '?lang=' . $locale, 'attr') ?>"
                        hreflang="<?= esc($locale, 'attr') ?>"
                        title="<?= esc(lang('auth.languages.' . $locale), 'attr') ?>"<?= service('request')->getLocale() === $locale ? ' aria-current="true"' : '' ?>
                    ><?= esc(strtoupper($locale)) ?></a>
                <?php endforeach ?>
            </nav>
        </header>
        <main class="dash-portal"><?= $this->renderSection('content') ?></main>
        <footer class="d-flex flex-wrap justify-content-center gap-3 small py-3"><?= $this->include('layouts/partials/legal_links') ?></footer>
        <?= $this->renderSection('scripts') ?>
    </body>
</html>
