<aside class="ah-sidebar" id="site-menu" aria-label="<?= esc(lang('Shell.navigation'), 'attr') ?>">
    <div class="ah-sidebar-heading">
        <a class="ah-brand" href="<?= site_url('dashboard') ?>"><img class="ah-brand-emblem" src="<?= base_url(brand()->logo) ?>" width="32" height="32" alt=""><span><?= esc(brand()->name) ?></span></a>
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
            <div class="ah-nav-section"><?= esc($vanillaCompany) ?></div>
            <a
                class="ah-menu-link"
                data-direct-navigation
                href="<?= site_url('dashboard') ?>"<?= $vanillaActive === 'dashboard' ? ' aria-current="page"' : '' ?>
            ><i class="bi bi-speedometer2" aria-hidden="true"></i><span class="ah-menu-link-label flex-grow-1"><?= esc(lang('Admin/Menu.dashboard')) ?></span></a>
            <?php
            foreach ($vanillaModules as $module): $isCurrent = in_array($vanillaModulePath, array_column($module['links'], 'path'), true);
            if (count($module['links']) === 1): $link = $module['links'][0];
            ?>
            <a
                class="ah-menu-link"
                data-direct-navigation
                href="<?= site_url($link['path']) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>
            ><i class="bi <?= esc($module['icon'], 'attr') ?>" aria-hidden="true"></i><span class="ah-menu-link-label flex-grow-1"><?= esc($module['name']) ?></span></a>
            <?php else: ?><details
                class="ah-nav-group"
                data-navigation-group="<?= esc($module['name'], 'attr') ?>"<?= $isCurrent ? ' data-current open' : '' ?>
            ><summary><i class="bi <?= esc($module['icon'], 'attr') ?>" aria-hidden="true"></i><span><?= esc($module['name']) ?></span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
            <div class="ah-menu-links mt-0">
                <?php foreach ($module['links'] as $link): ?>
                    <a
                        class="ah-menu-link mt-0 py-1"
                        style="margin-bottom: 2px"
                        href="<?= site_url($link['path']) ?>"<?= $vanillaModulePath === $link['path'] ? ' aria-current="page"' : '' ?>
                    ><span class="ah-menu-link-icon"><i class="bi <?= esc($link['icon'] ?? 'bi-dot', 'attr') ?>" aria-hidden="true"></i></span><span class="ah-menu-link-label flex-grow-1"><?= esc($link['label']) ?></span></a>
                <?php endforeach ?>
            </div>
            </details><?php endif; endforeach ?>
            <?php if (count($vanillaLinks) > 1): ?>
                <details
                    class="ah-nav-group"
                    data-navigation-group="<?= esc(lang('Admin/Menu.settings'), 'attr') ?>"<?= $vanillaIsSettings ? ' data-current open' : '' ?>
                ><summary><i class="bi bi-gear" aria-hidden="true"></i><span><?= esc(lang('Admin/Menu.settings')) ?></span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                <div class="ah-menu-links mt-0" id="settings-submenu">
                    <?php foreach ($vanillaLinks as $link): if (in_array($link['key'], ['dashboard', 'general'], true)) {
                    continue;
                    } ?>
                    <a
                        class="ah-menu-link mt-0 py-1"
                        style="margin-bottom: 2px"
                        href="<?= site_url($link['path']) ?>"<?= $vanillaActive === $link['key'] ? ' aria-current="page"' : '' ?>
                    ><span class="ah-menu-link-icon"><i class="bi <?= esc($link['icon'], 'attr') ?>" aria-hidden="true"></i></span><span class="ah-menu-link-label flex-grow-1"><?= esc($link['label']) ?></span><?php if ($link['count'] !== null): ?><span class="menu-count ms-auto order-last"><span class="badge rounded-pill bg-primary"><?= (int) $link['count'] ?></span></span><?php endif ?></a>
                <?php endforeach ?>
            </div>
            </details><?php endif ?>
        </nav>
    </div>
    <nav class="ah-icon-rail" aria-label="<?= esc(lang('Shell.icon_rail'), 'attr') ?>">
        <a
            class="btn ah-rail-group"
            href="<?= site_url('dashboard') ?>"
            aria-label="<?= esc(lang('Admin/Menu.dashboard'), 'attr') ?>"
            title="<?= esc(lang('Admin/Menu.dashboard'), 'attr') ?>"<?= $vanillaActive === 'dashboard' ? ' aria-current="page" data-current' : '' ?>
        ><i class="bi bi-speedometer2" aria-hidden="true"></i><span><?= esc(lang('Admin/Menu.dashboard')) ?></span></a>
        <?php
        foreach ($vanillaModules as $module): $isCurrent = in_array($vanillaModulePath, array_column($module['links'], 'path'), true);
        if (count($module['links']) === 1):
        ?>
            <a
                class="btn ah-rail-group"
                href="<?= site_url($module['links'][0]['path']) ?>"
                title="<?= esc($module['name'], 'attr') ?>"<?= $isCurrent ? ' aria-current="page" data-current' : '' ?>
            ><i class="bi <?= esc($module['icon'], 'attr') ?>" aria-hidden="true"></i><span><?= esc($module['name']) ?></span></a>
        <?php else: ?>
            <button
                type="button"
                class="btn ah-rail-group"
                data-rail-group="<?= esc($module['name'], 'attr') ?>"
                data-rail-title="<?= esc($module['name'], 'attr') ?>"
                aria-controls="site-rail-panel"
                aria-expanded="false"<?= $isCurrent ? ' data-current' : '' ?>
            >
                <i class="bi <?= esc($module['icon'], 'attr') ?>" aria-hidden="true"></i><span><?= esc($module['name']) ?></span>
            </button>
        <?php
        endif;
        endforeach
        ?>
        <?php if (count($vanillaLinks) > 1): ?>
            <button
                type="button"
                class="btn ah-rail-group"
                data-rail-group="<?= esc(lang('Admin/Menu.settings'), 'attr') ?>"
                data-rail-title="<?= esc(lang('Admin/Menu.settings'), 'attr') ?>"
                aria-controls="site-rail-panel"
                aria-expanded="false"<?= $vanillaIsSettings ? ' data-current' : '' ?>
            >
                <i class="bi bi-gear" aria-hidden="true"></i><span><?= esc(lang('Admin/Menu.settings')) ?></span>
            </button>
        <?php endif ?>
    </nav>
    <section aria-labelledby="site-rail-title" class="ah-rail-panel" data-rail-panel="" hidden="" id="site-rail-panel">
        <div class="ah-rail-panel-header">
            <h2 id="site-rail-title" tabindex="-1">
                <span aria-hidden="true" class="ah-rail-heading-icon"></span><span data-rail-heading-label=""></span>
            </h2>
            <button
                aria-label="<?= esc(lang('Shell.close_section'), 'attr') ?>"
                class="btn ah-icon-btn ah-rail-close"
                data-rail-close=""
                type="button"
            >
                <i aria-hidden="true" class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="ah-rail-panel-links"></div>
    </section>
    <div class="ah-rail-foot">
        <a
            class="disabled"
            aria-disabled="true"
            tabindex="-1"
            aria-label="<?= esc(lang('Shell.help_manual'), 'attr') ?>"
        ><i class="bi bi-book" aria-hidden="true"></i><span><?= esc(lang('Shell.help_manual')) ?></span></a>
    </div>
</aside>
