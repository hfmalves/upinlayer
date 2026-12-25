<?php
$path = trim(service('request')->getUri()->getPath(), '/');
$links = [['admin', 'bi-buildings', lang('Platform.companies'), $path === 'admin' || str_starts_with($path, 'admin/companies')],
    ['admin/plans', 'bi-boxes', lang('Platform.plans'), str_starts_with($path, 'admin/plans')],
    ['admin/admins', 'bi-person-gear', lang('Admins.title'), $path === 'admin/admins'],
    ['admin/backups', 'bi-cloud-check', lang('Backups.title'), $path === 'admin/backups'],
    ['admin/legal', 'bi-file-earmark-text', lang('Legal.title'), str_starts_with($path, 'admin/legal')],
    ['admin/jobs', 'bi-gear-wide-connected', lang('Jobs.title'), $path === 'admin/jobs'],
    ['admin/audit', 'bi-clock-history', lang('Audit.title'), $path === 'admin/audit']];
?>
<aside class="ah-sidebar" id="site-menu" aria-label="<?= esc(lang('Shell.navigation'), 'attr') ?>">
    <div class="ah-sidebar-heading">
        <a class="ah-brand" href="<?= site_url('admin') ?>"><img class="ah-brand-emblem" src="<?= base_url(brand()->logo) ?>" width="32" height="32" alt=""><span><?= esc(brand()->name) ?></span></a>
        <button
            type="button"
            class="btn ah-sidebar-close"
            data-menu-close
            aria-label="<?= esc(lang('Shell.close_navigation'), 'attr') ?>"
        >
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <div class="ah-menu-scroll">
        <nav class="ah-navigation" aria-label="<?= esc(lang('Shell.main_navigation'), 'attr') ?>">
            <div class="ah-nav-section"><?= esc(lang('Platform.area')) ?></div>
            <?php foreach ($links as [$url, $icon, $label, $active]): ?>
                <a class="ah-menu-link" href="<?= site_url($url) ?>"<?= $active ? ' aria-current="page"' : '' ?>><i class="bi <?= $icon ?>" aria-hidden="true"></i><span class="ah-menu-link-label flex-grow-1"><?= esc($label) ?></span></a>
            <?php endforeach ?>
        </nav>
    </div>
    <nav class="ah-icon-rail" aria-label="<?= esc(lang('Shell.icon_rail'), 'attr') ?>">
        <?php foreach ($links as [$url, $icon, $label, $active]): ?>
            <a
                class="btn ah-rail-group"
                href="<?= site_url($url) ?>"
                title="<?= esc($label, 'attr') ?>"<?= $active ? ' aria-current="page" data-current' : '' ?>
            ><i class="bi <?= $icon ?>" aria-hidden="true"></i><span><?= esc($label) ?></span></a>
        <?php endforeach ?>
    </nav>
    <section aria-labelledby="site-rail-title" class="ah-rail-panel" data-rail-panel hidden id="site-rail-panel">
        <div class="ah-rail-panel-header">
            <h2 id="site-rail-title" tabindex="-1">
                <span aria-hidden="true" class="ah-rail-heading-icon"></span><span data-rail-heading-label></span>
            </h2>
            <button
                aria-label="<?= esc(lang('Shell.close_section'), 'attr') ?>"
                class="btn ah-icon-btn ah-rail-close"
                data-rail-close
                type="button"
            >
                <i aria-hidden="true" class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="ah-rail-panel-links"></div>
    </section>
</aside>
