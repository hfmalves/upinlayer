<?php $this->setData((new \App\Services\VanillaNavigation())->context()); ?>
<!doctype html>
<html
    lang="<?= esc(service('request')->getLocale(), 'attr') ?>"
    dir="ltr"
    data-bs-theme="light"
    data-layout="vertical"<?= brand_attributes() ?>
    data-rail-labels="show"
    data-rail-tooltips="show"
>
    <head><?= $this->include('layouts/partials/app_head') ?><?= $this->renderSection('styles') ?></head>
    <body data-page="app">
        <a href="#main-content" class="visually-hidden-focusable ah-skip"><?= esc(lang('Shell.skip_to_content')) ?></a>
        <div class="ah-shell">
            <?= $this->include('layouts/partials/topbar') ?>
            <?= $this->include('layouts/partials/sidebar') ?>
            <button
                type="button"
                class="ah-menu-backdrop"
                data-menu-close
                aria-label="<?= esc(lang('Shell.close_navigation'), 'attr') ?>"
            >
            </button>
            <main class="ah-main" id="main-content" tabindex="-1">
                <div class="ah-page-content">
                    <?= $this->include('layouts/partials/support_notice') ?>
                    <?= $this->include('layouts/partials/plan_notice') ?>
                    <?= $this->include('layouts/partials/legal_notice') ?>
                    <?= $this->renderSection('content') ?>
                </div>
                <?= $this->include('layouts/partials/footer') ?>
            </main>
        </div>
        <?= $this->include('layouts/partials/display_settings') ?>
        <?= $this->include('layouts/partials/search') ?>
        <div
            class="toast-container position-fixed bottom-0 end-0 p-3 ah-toasts"
            id="app-toasts"
            aria-live="polite"
            aria-atomic="false"
        ></div>
        <?= $this->include('layouts/partials/app_scripts') ?>
        <?= $this->renderSection('scripts') ?>
        <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    </body>
</html>
