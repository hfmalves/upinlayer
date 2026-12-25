<?php
/** Platform area, outside any company. */
$admin = session('platform_admin') ?? [];
$this->setData(['isPlatform' => true, 'vanillaUser' => $admin, 'vanillaInitials' => mb_strtoupper(mb_substr($admin['name'] ?? '', 0, 1)), 'vanillaCompany' => lang('Platform.area')]);
?>
<!doctype html>
<html
    lang="<?= esc(service('request')->getLocale(), 'attr') ?>"
    dir="ltr"
    data-bs-theme="light"
    data-layout="vertical"<?= brand_attributes() ?>
    data-rail-labels="show"
    data-rail-tooltips="show"
>
    <head>
        <?= $this->include('layouts/partials/app_head') ?>
        <style>
            .ah-main {
                padding-block-start: .75rem;
            }
        </style>
        <?= $this->renderSection('styles') ?>
    </head>
    <body data-page="platform">
        <a href="#main-content" class="visually-hidden-focusable ah-skip"><?= esc(lang('Shell.skip_to_content')) ?></a>
        <div class="ah-shell">
            <?= $this->include('layouts/partials/topbar') ?>
            <?= $this->include('layouts/platform/sidebar') ?>
            <button
                type="button"
                class="ah-menu-backdrop"
                data-menu-close
                aria-label="<?= esc(lang('Shell.close_navigation'), 'attr') ?>"
            >
            </button>
            <main class="ah-main" id="main-content" tabindex="-1">
                <div
                    class="ah-page-content"
                    id="page-content"
                    data-save-error="<?= esc(lang('Platform.save_error'), 'attr') ?>"
                >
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
        <script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=4"></script>
        <?= $this->renderSection('scripts') ?>
    </body>
</html>
