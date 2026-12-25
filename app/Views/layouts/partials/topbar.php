<?php
/** Shared by the company and platform areas; $isPlatform hides what only companies have. */ $isPlatform ??= false;
$notifications = $isPlatform ? [] : $vanillaNotifications ?? [];
$unread = count(array_filter(array_column($notifications, 'unread')));
$homeUrl = site_url($isPlatform ? 'admin' : 'dashboard');
?>
<header class="ah-header">
    <div class="ah-header-start">
        <div class="ah-masthead">
            <a aria-label="<?= esc(brand()->name, 'attr') ?>" class="ah-brand" href="<?= $homeUrl ?>">
            <img alt="" class="ah-brand-emblem" height="32" src="<?= base_url(brand()->logo) ?>" width="32"/><span><?= esc(brand()->name) ?></span></a>
            <button
                aria-controls="site-menu"
                aria-expanded="false"
                aria-label="<?= esc(lang('Shell.toggle_navigation'), 'attr') ?>"
                class="btn ah-icon-btn ah-menu-toggle d-none"
                aria-hidden="true"
                tabindex="-1"
                data-menu-toggle=""
                type="button"
            >
                <i aria-hidden="true" class="bi bi-layout-sidebar-inset"></i>
            </button>
        </div>
        <button
            aria-label="<?= esc(lang('Shell.search'), 'attr') ?>"
            class="btn ah-search-trigger"
            data-bs-target="#site-search"
            data-bs-toggle="modal"
            type="button"
        >
            <i aria-hidden="true" class="bi bi-search"></i><span><?= esc(lang('Shell.search_workspace')) ?></span><kbd dir="ltr"><?= esc(lang('Shell.ctrl_k')) ?></kbd>
        </button>
    </div>
    <div class="ah-header-tools">
        <div class="dropdown<?= $isPlatform ? ' d-none' : '' ?>">
            <button
                aria-controls="header-apps"
                aria-expanded="false"
                aria-label="<?= esc(lang('Shell.launch_apps'), 'attr') ?>"
                class="btn ah-icon-btn ah-app-trigger ah-header-trigger"
                data-bs-offset="0,7"
                data-bs-toggle="dropdown"
                type="button"
            >
                <i aria-hidden="true" class="bi bi-rocket-takeoff"></i><span class="ah-app-trigger-label"><span><?= esc(lang('Shell.apps')) ?></span></span>
            </button>
            <div
                class="dropdown-menu dropdown-menu-end ah-header-menu ah-app-menu ah-header-menu-wide"
                id="header-apps"
            >
                <h2 class="ah-header-menu-title"><span><?= esc(lang('Shell.applications')) ?></span></h2>
                <ul class="ah-app-launcher list-unstyled mb-0">
                    <?php
                    $tones = ['blue', 'green', 'orange', 'purple', 'teal', 'pink'];
                    $apps = array_map(static fn (array $module): array => [$module['links'][0]['path'], $module['icon'], $module['name']], array_values($vanillaModules ?? []));
                    if (in_array('general', array_column($vanillaLinks ?? [], 'key'), true)) {
                        $apps[] = ['settings', 'bi-gear', lang('Admin/SettingsNavigation.title')];
                    }
                    ?>
                    <?php foreach ($apps as $i => [$path, $icon, $name]): ?>
                        <li>
                            <a class="dropdown-item ah-dashboard-<?= $tones[$i % count($tones)] ?>" href="<?= site_url($path) ?>"><span aria-hidden="true" class="ah-dashboard-kpi-icon"><i class="bi <?= esc($icon, 'attr') ?>"></i></span><span><?= esc($name) ?></span></a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
        <div class="dropdown<?= $isPlatform ? ' d-none' : '' ?>">
            <button
                aria-controls="header-languages"
                aria-expanded="false"
                aria-label="<?= esc(lang('Shell.interface_language'), 'attr') ?>"
                class="btn ah-icon-btn ah-language-trigger ah-header-trigger"
                data-bs-offset="0,7"
                data-bs-toggle="dropdown"
                type="button"
            >
                <img
                    alt=""
                    class="ah-language-flag"
                    data-active-language-flag=""
                    data-server-flag="<?= base_url('vendor/flag-icons/flags/4x3/'.(['pt'=>'pt','en'=>'us','es'=>'es','fr'=>'fr','it'=>'it','ch'=>'cn'][service('request')->getLocale()] ?? 'us').'.svg') ?>"
                    height="15"
                    src="<?= base_url('vendor/flag-icons/flags/4x3/us.svg') ?>"
                    width="20"/
                ><span
                    class="ah-language-code"
                    data-active-language=""
                    data-server-locale="<?= esc(strtoupper(service('request')->getLocale()), 'attr') ?>"
                ><?= esc(lang('Shell.en')) ?></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end ah-header-menu ah-language-menu" id="header-languages">
                <h2 class="ah-header-menu-title"><span><?= esc(lang('Shell.language')) ?></span></h2>
                <ul class="list-unstyled mb-0">
                    <?php foreach (config(\Config\App::class)->supportedLocales as $locale): ?>
                        <li>
                            <a
                                class="dropdown-item ah-language-option"
                                href="<?= site_url('language/'.$locale) ?>"
                                hreflang="<?= esc($locale, 'attr') ?>"<?= service('request')->getLocale() === $locale ? ' aria-current="true"' : '' ?>
                            ><img
                                class="ah-language-flag"
                                src="<?= base_url('vendor/flag-icons/flags/4x3/'.(['pt'=>'pt','en'=>'us','es'=>'es','fr'=>'fr','it'=>'it','ch'=>'cn'][$locale] ?? 'us').'.svg') ?>"
                                width="20"
                                height="15"
                                alt=""
                            ><bdi><?= esc(lang('auth.languages.'.$locale)) ?></bdi></a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
        <button
            aria-label="<?= esc(lang('Shell.enter_fullscreen'), 'attr') ?>"
            class="btn ah-icon-btn d-none d-lg-inline-grid"
            data-fullscreen=""
            type="button"
        >
            <i aria-hidden="true" class="bi bi-arrows-fullscreen"></i>
        </button>
        <button
            aria-label="<?= esc(lang('Shell.use_dark_mode'), 'attr') ?>"
            class="btn ah-icon-btn"
            data-theme-toggle=""
            type="button"
        >
            <i aria-hidden="true" class="bi bi-moon-stars"></i>
        </button>
        <button
            aria-label="<?= esc(lang('Shell.display_settings'), 'attr') ?>"
            class="btn ah-icon-btn"
            data-bs-target="#display-settings"
            data-bs-toggle="offcanvas"
            type="button"
        >
            <i aria-hidden="true" class="bi bi-sliders"></i>
        </button>
        <div class="dropdown<?= $isPlatform ? ' d-none' : '' ?>">
            <button
                aria-controls="header-notifications"
                aria-expanded="false"
                aria-label="<?= esc(lang('Shell.notifications'), 'attr') ?>"
                class="btn ah-icon-btn ah-notice-btn ah-header-trigger"
                data-bs-auto-close="outside"
                data-bs-offset="0,7"
                data-bs-toggle="dropdown"
                type="button"
            >
                <i aria-hidden="true" class="bi bi-bell"></i><span aria-hidden="true" class="ah-notice-badge" data-unread=""<?= $unread ? '' : ' hidden' ?>><?= $unread ?></span>
            </button>
            <section
                aria-labelledby="header-notice-title"
                class="dropdown-menu dropdown-menu-end ah-header-menu ah-notice-menu ah-header-menu-wide"
                id="header-notifications"
            >
                <div class="ah-notice-header">
                    <div>
                        <h2 class="ah-header-menu-title" id="header-notice-title">
                            <span><?= esc(lang('Shell.notifications')) ?></span>
                        </h2>
                        <p class="ah-notice-summary" data-notice-summary="">
                            <?= esc(lang('Shell.no_notifications')) ?>
                        </p>
                    </div>
                    <button class="btn btn-sm ah-header-action" data-notices-read="" type="button">
                        <span><?= esc(lang('Shell.mark_all_read')) ?></span>
                    </button>
                </div>
                <div class="ah-notice-controls">
                    <div class="ah-notice-filters">
                        <button aria-pressed="true" class="btn btn-sm" data-notice-filter="all" type="button">
                            <span><?= esc(lang('Shell.all')) ?></span>
                        </button>
                        <button aria-pressed="false" class="btn btn-sm" data-notice-filter="unread" type="button">
                            <span><?= esc(lang('Shell.unread')) ?></span>
                        </button>
                    </div>
                    <button
                        aria-label="<?= esc(lang('Shell.mute_badge'), 'attr') ?>"
                        aria-pressed="false"
                        class="btn ah-icon-btn ah-header-action"
                        data-notice-mute=""
                        title="<?= esc(lang('Shell.mute_badge'), 'attr') ?>"
                        type="button"
                    >
                        <i aria-hidden="true" class="bi bi-bell-slash"></i>
                    </button>
                </div>
                <ul class="ah-notice-list list-unstyled mb-0">
                    <?php foreach ($notifications as $notification): ?>
                        <li
                            class="ah-notice-row"
                            data-notice-id="<?= $notification['id'] ?>"<?= $notification['unread'] ? ' data-notice-unread' : '' ?>
                        >
                            <a
                                class="dropdown-item ah-notice-link d-flex gap-2"
                                data-notice-link
                                href="<?= esc($notification['url'] ?? site_url('dashboard'), 'attr') ?>"
                            >
                                <i class="bi <?= esc($notification['icon'], 'attr') ?>" aria-hidden="true"></i>
                                <span class="ah-notice-copy">
                                    <strong><?= esc($notification['text']) ?></strong>
                                    <small><?= esc($notification['date']) ?></small>
                                </span>
                            </a>
                            <button type="button" class="btn ah-icon-btn ah-notice-state" data-notice-toggle>
                                <i class="bi bi-envelope" aria-hidden="true"></i>
                            </button>
                        </li>
                    <?php endforeach ?>
                </ul>
                <p class="ah-notice-empty" data-notice-empty=""><?= esc(lang('Shell.no_notifications')) ?></p>
                <span class="visually-hidden" data-notice-status="" role="status"></span>
            </section>
        </div>
        <div class="dropdown">
            <button
                aria-controls="header-account"
                aria-expanded="false"
                aria-label="<?= esc(lang('Shell.account_menu'), 'attr') ?>"
                class="btn ah-profile-button ah-header-trigger"
                data-page-part="account-button"
                data-bs-offset="0,7"
                data-bs-toggle="dropdown"
                type="button"
            >
                <span aria-hidden="true" class="ah-avatar ah-header-avatar"><?= esc($vanillaInitials) ?></span><bdi class="ah-account-name"><?= esc($vanillaUser['name'] ?? lang('Common.user')) ?></bdi><i aria-hidden="true" class="bi bi-chevron-down"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end ah-header-menu ah-account-menu" id="header-account">
                <div class="ah-account-identity" data-page-part="account-identity">
                    <span aria-hidden="true" class="ah-avatar ah-header-avatar"><?= esc($vanillaInitials) ?></span>
                    <div>
                        <strong><bdi><?= esc($vanillaUser['name'] ?? lang('Common.user')) ?></bdi></strong>
                        <small><bdi><?= esc($vanillaUser['email'] ?? '') ?></bdi></small>
                        <small><bdi><?= esc($vanillaCompany) ?></bdi></small>
                    </div>
                </div>
                <?php if ($isPlatform): ?>
                    <ul class="list-unstyled mb-0">
                        <li>
                            <a class="dropdown-item" href="<?= site_url('admin/account') ?>"><i aria-hidden="true" class="bi bi-person"></i><span><?= esc(lang('Shell.profile')) ?></span></a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= site_url('admin/account') . '#password' ?>"><i aria-hidden="true" class="bi bi-shield-check"></i><span><?= esc(lang('Shell.security')) ?></span></a>
                        </li>
                    </ul>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <li>
                            <a class="dropdown-item" href="<?= site_url('account') ?>"><i aria-hidden="true" class="bi bi-person"></i><span><?= esc(lang('Shell.profile')) ?></span></a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= site_url('settings') ?>"><i aria-hidden="true" class="bi bi-gear"></i><span><?= esc(lang('Shell.account_settings')) ?></span></a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= site_url('account') . '#password' ?>"><i aria-hidden="true" class="bi bi-shield-check"></i><span><?= esc(lang('Shell.security')) ?></span></a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= site_url('settings/company/plan') ?>"><i aria-hidden="true" class="bi bi-credit-card"></i><span><?= esc(lang('Shell.billing_subscription')) ?></span></a>
                        </li>
                    </ul>
                <?php endif ?>
                <ul class="ah-header-menu-footer list-unstyled mb-0">
                    <?php if ($isPlatform): ?>
                        <li>
                            <form method="post" action="<?= site_url('admin/logout') ?>">
                                <?= csrf_field() ?>
                                <button class="dropdown-item ah-sign-out">
                                    <i aria-hidden="true" class="bi bi-box-arrow-right"></i><span><?= esc(lang('Shell.sign_out')) ?></span>
                                </button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li>
                            <a class="dropdown-item ah-sign-out" href="<?= site_url('logout') ?>"><i aria-hidden="true" class="bi bi-box-arrow-right"></i><span><?= esc(lang('Shell.sign_out')) ?></span></a>
                        </li>
                    <?php endif ?>
                </ul>
            </div>
        </div>
    </div>
</header>
