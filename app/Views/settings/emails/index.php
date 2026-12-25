<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('dist/css/rich-text-editor.css') ?>">
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$canEdit = auth_can('settings.emails.update');
$languages = ['pt' => 'Português', 'en' => 'English', 'es' => 'Español', 'fr' => 'Français', 'it' => 'Italiano', 'ch' => '中文'];
$flags = ['pt' => 'pt', 'en' => 'gb', 'es' => 'es', 'fr' => 'fr', 'it' => 'it', 'ch' => 'cn'];
?>
<?= view('layouts/partials/page_heading', ['heading' => $labels['emails_title']], ['saveData' => false]) ?>
<script type="application/json" id="email-page-config"><?= $config ?></script>
<div class="ah-member-tabs" role="tablist" aria-label="<?= esc($labels['emails_title'], 'attr') ?>">
    <a
        href="#sender"
        id="email-tab-sender"
        class="active"
        data-bs-toggle="pill"
        data-bs-target="#email-pane-sender"
        data-email-tab
        role="tab"
        aria-controls="email-pane-sender"
        aria-selected="true"
        aria-current="true"
    ><i class="bi bi-pen" aria-hidden="true"></i> <?= esc($labels['sender_tab']) ?></a>
    <a
        href="#templates"
        id="email-tab-templates"
        data-bs-toggle="pill"
        data-bs-target="#email-pane-templates"
        data-email-tab
        role="tab"
        aria-controls="email-pane-templates"
        aria-selected="false"
    ><i class="bi bi-file-earmark-text" aria-hidden="true"></i> <?= esc($labels['templates_tab']) ?></a>
</div>
<div class="tab-content">
    <div class="tab-pane show active" id="email-pane-sender" role="tabpanel" aria-labelledby="email-tab-sender">
        <div class="row g-3 align-items-start" id="email-settings">
            <div class="col-lg-8">
                <div class="ah-stack">
                    <section class="card ah-card">
                        <div class="card-header ah-card-heading">
                            <div>
                                <h2><?= esc($labels['sender_title']) ?></h2>
                                <p class="small ah-muted mb-0"><?= esc($labels['sender_help']) ?></p>
                            </div>
                        </div>
                        <div class="card-body">
                            <form id="email-sender-form" novalidate>
                                <fieldset class="row g-3"<?= $canEdit ? '' : ' disabled' ?>>
                                    <?php foreach (['sender_name' => ['sender_name', 'text', 150], 'sender_email' => ['sender_email', 'email', 190], 'reply_to_email' => ['reply_email', 'email', 190]] as $name => [$label, $type, $max]): ?>
                                        <div class="col-md-4">
                                            <label class="ah-field">
                                                <span><?= esc($labels[$label]) ?><?php if ($name === 'sender_name'): ?> <span class="text-danger" aria-hidden="true">*</span><?php endif ?></span>
                                                <input
                                                    class="form-control"
                                                    type="<?= $type ?>"
                                                    name="<?= $name ?>"
                                                    maxlength="<?= $max ?>"
                                                    value="<?= esc($sender[$name], 'attr') ?>"<?= $name === 'sender_name' ? ' aria-required="true"' : '' ?>
                                                >
                                            </label>
                                        </div>
                                    <?php endforeach ?>
                                </fieldset>
                            </form>
                        </div>
                    </section>
                    <section class="card ah-card">
                        <div class="card-header ah-card-heading">
                            <div>
                                <h2><?= esc($labels['signatures_title']) ?></h2>
                                <p class="small ah-muted mb-0"><?= esc($labels['signatures_help']) ?></p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div
                                class="ah-member-tabs"
                                role="tablist"
                                aria-label="<?= esc($labels['signatures_title'], 'attr') ?>"
                            >
                                <?php
                                foreach ($locales as $locale): $selected = $locale === $activeLocale;
                                $code = esc($locale, 'attr');
                                ?>
                                <a
                                    href="#signature-<?= $code ?>"
                                    id="signature-tab-<?= $code ?>"
                                    class="<?= $selected ? 'active' : '' ?>"
                                    data-bs-toggle="pill"
                                    data-bs-target="#signature-<?= $code ?>"
                                    data-signature-tab="<?= $code ?>"
                                    role="tab"
                                    aria-controls="signature-<?= $code ?>"
                                    aria-selected="<?= $selected ? 'true' : 'false' ?>"<?= $selected ? ' aria-current="true"' : '' ?>
                                ><span class="fi fi-<?= $flags[$locale] ?? 'xx' ?> rounded-1" aria-hidden="true"></span> <?= esc($languages[$locale] ?? strtoupper($locale)) ?></a>
                                <?php endforeach ?>
                            </div>
                            <div class="tab-content">
                                <?php foreach ($locales as $locale): ?>
                                    <div
                                        class="tab-pane<?= $locale === $activeLocale ? ' show active' : '' ?>"
                                        id="signature-<?= esc($locale, 'attr') ?>"
                                        role="tabpanel"
                                        aria-labelledby="signature-tab-<?= esc($locale, 'attr') ?>"
                                    >
                                        <div
                                            class="ah-editor-example"
                                            data-rich-editor="full"
                                            data-signature="<?= esc($locale, 'attr') ?>"
                                        >
                                            <div class="ah-editor-frame">
                                                <?php if ($canEdit): ?>
                                                    <?= view('settings/emails/partials/toolbar', ['labels' => $labels, 'source' => false], ['saveData' => false]) ?>
                                                <?php endif ?>
                                                <div
                                                    data-editor-body
                                                    aria-labelledby="signature-tab-<?= esc($locale, 'attr') ?>"
                                                ></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <div class="col-lg-4">
                <section class="card ah-card">
                    <div class="card-header ah-card-heading">
                        <div>
                            <h2><?= esc($labels['preview']) ?></h2>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="border rounded-3 overflow-hidden">
                            <div class="p-3 border-bottom">
                                <strong class="d-block text-break" data-preview-name></strong><small class="ah-muted text-break" data-preview-email></small>
                            </div>
                            <iframe
                                class="d-block w-100 border-0 bg-white"
                                style="height: 15rem"
                                sandbox=""
                                title="<?= esc($labels['preview'], 'attr') ?>"
                                data-preview-body
                            ></iframe>
                        </div>
                        <?php if ($canEdit): ?>
                            <button
                                type="submit"
                                form="email-sender-form"
                                class="btn btn-primary w-100 mt-3"
                                data-email-save
                                disabled
                            >
                                <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('Admin/Settings.save_changes')) ?>
                            </button>
                        <?php endif ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <div class="tab-pane" id="email-pane-templates" role="tabpanel" aria-labelledby="email-tab-templates">
        <?= view('settings/emails/partials/templates', compact('templates', 'labels', 'locales', 'languages', 'flags', 'canEdit'), ['saveData' => false]) ?>
    </div>
</div>
<div
    class="modal fade"
    id="rich-editor-insert"
    tabindex="-1"
    aria-labelledby="rich-editor-insert-title"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="rich-editor-insert-title"></h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc($labels['close'], 'attr') ?>"
                >
                </button>
            </div>
            <form id="rich-editor-insert-form">
                <div class="modal-body ah-stack">
                    <label class="ah-field">
                        <span>URL</span>
                        <input
                            type="url"
                            class="form-control"
                            id="rich-editor-url"
                            name="url"
                            placeholder="https://"
                            required
                        >
                    </label>
                    <div data-editor-image-details hidden>
                        <label class="ah-field">
                            <span><?= esc($labels['image_alt']) ?></span>
                            <input type="text" class="form-control" id="rich-editor-alt" maxlength="150">
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc($labels['close']) ?>
                    </button>
                    <button type="submit" class="btn btn-primary"><?= esc($labels['insert']) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/emails.js') ?>?v=7"></script>
<?= $this->endSection() ?>
