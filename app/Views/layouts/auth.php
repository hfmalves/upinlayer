<?php $signIn = sign_in_brand(); ?>
<!doctype html>
<html
    lang="<?= esc(service('request')->getLocale(), 'attr') ?>"
    dir="ltr"
    data-bs-theme="light"
    data-layout="vertical"<?= brand_attributes() ?>
    data-rail-labels="show"
    data-rail-tooltips="show"
>
    <head><?= $this->include('layouts/partials/auth_head') ?></head>
    <body data-page="auth-login-cover">
        <div class="ah-auth ah-auth-cover">
            <header class="ah-auth-header">
                <a
                    class="ah-brand"
                    href="<?= site_url('auth/login') ?>"
                    aria-label="<?= esc(lang('auth.sign_in_title'), 'attr') ?>"
                ><img class="ah-brand-emblem" src="<?= esc($signIn['logo']) ?>" alt="" width="32" height="32" style="object-fit: contain"><span><?= esc($signIn['name']) ?></span></a>
                <nav aria-label="<?= esc(lang('auth.screen_options'), 'attr') ?>">
                    <div class="dropdown">
                        <button
                            type="button"
                            class="btn ah-auth-tool"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="<?= esc(lang('Common.language'), 'attr') ?>"
                        >
                            <i class="bi bi-globe" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php foreach (config(\Config\App::class)->supportedLocales as $locale): ?>
                                <li>
                                    <a
                                        class="dropdown-item<?= service('request')->getLocale() === $locale ? ' active' : '' ?>"
                                        href="<?= site_url('language/'.$locale) ?>"
                                        hreflang="<?= esc($locale, 'attr') ?>"<?= service('request')->getLocale() === $locale ? ' aria-current="true"' : '' ?>
                                    ><?= esc(lang('auth.languages.'.$locale)) ?></a>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </div>
                    <button
                        type="button"
                        class="btn ah-auth-tool"
                        data-auth-theme-toggle
                        aria-label="<?= esc(lang('auth.change_theme'), 'attr') ?>"
                        aria-pressed="false"
                    >
                        <i class="bi bi-moon-stars" aria-hidden="true"></i>
                    </button>
                </nav>
            </header>
            <main class="ah-auth-center" id="main-content" tabindex="-1">
                <section class="ah-auth-box" aria-labelledby="auth-title">
                    <?= $this->renderSection('content') ?>
                </section>
            </main>
            <aside class="ah-auth-art" aria-labelledby="auth-art-title">
                <div class="ah-auth-art-content">
                    <div class="ah-auth-art-intro">
                        <h2 id="auth-art-title"><?= esc(lang('auth.panel_title')) ?></h2>
                        <p><?= esc(lang('auth.panel_description')) ?></p>
                    </div>
                    <section class="ah-preview" aria-label="<?= esc($signIn['name'], 'attr') ?>">
                        <div class="ah-preview-header">
                            <span><span class="ah-preview-mark"><i class="bi bi-shield-check" aria-hidden="true"></i></span><?= esc($signIn['name']) ?></span>
                        </div>
                        <div class="ah-preview-body">
                            <dl class="ah-preview-events">
                                <?php foreach (['Admin/Menu.settings_company'=>'bi-buildings','Admin/Menu.settings_users'=>'bi-people','Admin/Menu.settings_permissions'=>'bi-shield-check','Admin/UserAdmin.ui.two_factor'=>'bi-key'] as $label=>$icon): ?>
                                    <div>
                                        <dt>
                                            <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i><?= esc(lang($label)) ?>
                                        </dt>
                                        <dd><i class="bi bi-check2" aria-hidden="true"></i></dd>
                                    </div>
                                <?php endforeach ?>
                            </dl>
                        </div>
                    </section>
                </div>
            </aside>
            <footer class="ah-auth-footer">
                <span>&copy; <?= date('Y') ?> <?= esc($signIn['name']) ?></span><?= $this->include('layouts/partials/legal_links') ?><?php if (brand()->vendorName !== ''): ?><a href="<?= esc(brand()->vendorUrl, 'attr') ?>"><?= esc(brand()->vendorName) ?></a><?php endif ?>
            </footer>
        </div>
        <div
            class="toast-container position-fixed bottom-0 end-0 p-3 ah-toasts"
            id="app-toasts"
            aria-live="polite"
            aria-atomic="false"
        ></div>
        <?= $this->include('layouts/partials/auth_scripts') ?>
        <?= $this->renderSection('scripts') ?>
    </body>
</html>
