<?php
/** Templates tab: list plus editing area. @var array $templates @var array $labels @var array $languages @var array $flags @var bool $canEdit */
$table = lang('Admin/UserAdmin.ui');
$statusTag = static fn (bool $active) => '<span class="badge rounded-pill ah-tag ah-tag-' . ($active ? 'success' : 'warning') . ' w-100 text-center justify-content-center" data-template-status>' . esc($active ? $labels['active'] : $labels['inactive']) . '</span>';
?>
<section class="card ah-card ah-data-panel ah-data-showcase w-100" id="email-templates-list">
    <header class="card-header ah-card-heading py-2 px-3 align-items-center">
        <div>
            <h2 class="h5 mb-1"><?= esc($labels['email_templates']) ?></h2>
            <p class="small mb-0 ah-muted"><?= esc($labels['email_templates_description']) ?></p>
        </div>
    </header>
    <div class="card-body p-2">
        <div class="dt-container w-100">
            <div class="row align-items-center gx-2 gy-0 mx-0 mt-0">
                <div class="col-12 col-md-6">
                    <div class="dt-search">
                        <label for="template-search"><?= esc($table['search']) ?></label>
                        <input
                            id="template-search"
                            type="search"
                            class="form-control form-control-sm py-1 px-2 w-auto"
                            data-template-search
                            placeholder="<?= esc($table['search'], 'attr') ?>"
                        >
                    </div>
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-template-clear>
                        <i class="bi bi-eraser" aria-hidden="true"></i> <?= esc($table['clear_filters']) ?>
                    </button>
                </div>
            </div>
            <div class="table-responsive overflow-y-hidden w-100">
                <table class="table table-sm table-hover align-middle ah-table ah-interactive-table w-100 mb-0">
                    <caption class="visually-hidden"><?= esc($labels['email_templates']) ?></caption>
                    <thead>
                        <tr>
                            <?php foreach (['name' => $table['name'], 'code' => $labels['code'], 'locales' => $labels['languages'], 'status' => $labels['state']] as $field => $label): ?>
                                <th
                                    scope="col"
                                    data-sort-column="<?= $field ?>"
                                    aria-sort="<?= $field === 'name' ? 'ascending' : 'none' ?>"
                                >
                                    <button
                                        type="button"
                                        class="btn btn-sm p-0 border-0 rounded-0 text-start w-100 d-flex align-items-center justify-content-between gap-2"
                                        data-template-sort="<?= $field ?>"
                                    >
                                        <?= esc($label) ?><i
                                            class="bi <?= $field === 'name' ? 'bi-sort-down' : 'bi-arrow-down-up' ?> opacity-50"
                                            aria-hidden="true"
                                        ></i>
                                    </button>
                                </th>
                            <?php endforeach ?>
                            <th scope="col" class="text-end"><?= esc($table['actions']) ?></th>
                        </tr>
                        <tr class="ah-column-filters">
                            <?php foreach (['name' => $table['name'], 'code' => $labels['code']] as $field => $label): ?>
                                <td>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm py-1 px-2"
                                        data-template-<?= $field ?>
                                        placeholder="<?= esc($table['filter'], 'attr') ?>"
                                        aria-label="<?= esc($label, 'attr') ?>"
                                    >
                                </td>
                            <?php endforeach ?>
                            <td>
                                <select
                                    class="form-select form-select-sm py-1 ps-2"
                                    data-template-locales
                                    aria-label="<?= esc($labels['languages'], 'attr') ?>"
                                >
                                    <option value=""><?= esc($table['all']) ?></option>
                                    <?php foreach ($locales as $locale): ?>
                                        <option value="<?= esc($locale, 'attr') ?>">
                                            <?= esc($languages[$locale] ?? strtoupper($locale)) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            </td>
                            <td>
                                <select
                                    class="form-select form-select-sm py-1 ps-2"
                                    data-template-status-filter
                                    aria-label="<?= esc($labels['state'], 'attr') ?>"
                                >
                                    <option value=""><?= esc($table['all']) ?></option>
                                    <option value="1"><?= esc($labels['active']) ?></option>
                                    <option value="0"><?= esc($labels['inactive']) ?></option>
                                </select>
                            </td>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody data-template-rows>
                        <?php foreach ($templates as $template): ?>
                            <tr
                                data-source="<?= esc($template['source'], 'attr') ?>"
                                data-code="<?= esc($template['code'], 'attr') ?>"
                                data-name="<?= esc($template['name'], 'attr') ?>"
                                data-locales="<?= esc(implode(' ', $template['locales']), 'attr') ?>"
                                data-status="<?= $template['active'] ? '1' : '0' ?>"
                            >
                                <td class="py-2"><strong><?= esc($template['name']) ?></strong></td>
                                <td class="py-2 ah-muted"><?= esc($template['code']) ?></td>
                                <td class="py-2">
                                    <span class="d-inline-flex gap-1" data-template-flags><?php foreach (array_intersect($locales, $template['locales']) as $locale): ?><span
                                        class="fi fi-<?= $flags[$locale] ?? 'xx' ?> rounded-1"
                                        role="img"
                                        aria-label="<?= esc($languages[$locale] ?? $locale, 'attr') ?>"
                                        title="<?= esc($languages[$locale] ?? $locale, 'attr') ?>"
                                    ></span><?php endforeach ?></span>
                                </td>
                                <td class="py-2"><?= $statusTag($template['active']) ?></td>
                                <td class="py-2">
                                    <div class="d-flex justify-content-end">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary text-nowrap"
                                            data-template-open
                                            disabled
                                        >
                                            <i class="bi bi-<?= $canEdit ? 'pencil' : 'eye' ?>" aria-hidden="true"></i> <?= esc($canEdit ? $labels['edit'] : $labels['view']) ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        <tr data-template-empty<?= $templates ? ' hidden' : '' ?>>
                            <td colspan="5" class="text-center py-3 ah-muted"><?= esc($labels['no_results']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="row align-items-center gx-2 gy-0 mx-0 mb-0">
                <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center gap-3">
                    <p
                        class="mb-0 dt-info"
                        data-template-count
                        data-label="<?= esc($table['results'], 'attr') ?>"
                        aria-live="polite"
                    ></p>
                    <label class="dt-length">
                        <?= esc($table['show']) ?>
                        <select class="form-select form-select-sm py-1 ps-2 w-auto" data-template-size>
                            <option>5</option>
                            <option selected>10</option>
                            <option>25</option>
                            <option>50</option>
                            <option>100</option>
                        </select>
                        <?= esc($table['entries']) ?>
                    </label>
                </div>
                <nav
                    class="col-12 col-lg-5 d-flex align-items-center justify-content-lg-end gap-2"
                    aria-label="<?= esc($table['results'], 'attr') ?>"
                >
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-template-prev>
                        <?= esc($table['previous']) ?>
                    </button>
                    <span class="small" data-template-page></span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-template-next>
                        <?= esc($table['next']) ?>
                    </button>
                </nav>
            </div>
        </div>
    </div>
</section>
<div class="row g-3 align-items-start" id="email-template-editor" hidden>
    <div class="col-lg-8">
        <section class="card ah-card">
            <div class="card-header ah-card-heading align-items-center">
                <div>
                    <h2 data-template-title tabindex="-1"></h2>
                    <p class="small ah-muted mb-0" data-template-code-label></p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-template-back>
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> <?= esc($labels['back']) ?>
                </button>
            </div>
            <div class="card-body">
                <div class="ah-member-tabs" role="group" aria-label="<?= esc($labels['languages'], 'attr') ?>">
                    <?php foreach ($locales as $locale): ?>
                        <a href="#" role="button" data-template-locale="<?= esc($locale, 'attr') ?>"><span class="fi fi-<?= $flags[$locale] ?? 'xx' ?> rounded-1" aria-hidden="true"></span> <?= esc($languages[$locale] ?? strtoupper($locale)) ?><i
                            class="bi bi-plus-circle small"
                            role="img"
                            aria-label="<?= esc($labels['missing_translation'], 'attr') ?>"
                            title="<?= esc($labels['missing_translation'], 'attr') ?>"
                            hidden
                        ></i></a>
                    <?php endforeach ?>
                </div>
                <fieldset class="ah-stack"<?= $canEdit ? '' : ' disabled' ?>>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-9">
                            <label class="ah-field">
                                <span><?= esc($labels['subject']) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                                <input type="text" class="form-control" maxlength="255" data-template-subject aria-required="true">
                            </label>
                        </div>
                        <div class="col-md-3">
                            <div class="form-check form-switch mb-2">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="template-active"
                                    data-template-active
                                >
                                <label class="form-check-label" for="template-active">
                                    <?= esc($labels['active_template']) ?>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div data-template-variables-box>
                        <p class="fw-semibold mb-1"><?= esc($labels['available_variables']) ?></p>
                        <div class="d-flex flex-wrap gap-2 mb-1" data-template-variables></div>
                        <?php if ($canEdit): ?>
                            <small class="ah-muted"><?= esc($labels['variables_hint']) ?></small>
                        <?php endif ?>
                    </div>
                    <div class="ah-editor-example ah-editor-full" data-rich-editor="full" data-template-body>
                        <p class="form-label" id="template-content-label"><?= esc($labels['content']) ?></p>
                        <div class="ah-editor-frame">
                            <?php if ($canEdit): ?>
                                <?= view('settings/emails/partials/toolbar', ['labels' => $labels, 'source' => true], ['saveData' => false]) ?>
                            <?php endif ?>
                            <div data-editor-body aria-labelledby="template-content-label"></div>
                            <textarea class="form-control border-0 font-monospace small" rows="12" spellcheck="false" aria-labelledby="template-content-label" data-template-code-area hidden></textarea>
                        </div>
                    </div>
                </fieldset>
            </div>
        </section>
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
                        <strong class="d-block text-break" data-template-preview-subject></strong><small class="ah-muted text-break" data-template-preview-sender></small>
                    </div>
                    <iframe
                        class="d-block w-100 border-0 bg-white"
                        style="height: 20rem"
                        sandbox=""
                        title="<?= esc($labels['preview'], 'attr') ?>"
                        data-template-preview
                    ></iframe>
                </div>
                <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-primary w-100 mt-3" data-template-save>
                        <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('Admin/Settings.save_changes')) ?>
                    </button>
                <?php endif ?>
            </div>
        </section>
    </div>
</div>
<div
    class="modal fade"
    id="email-template-discard"
    tabindex="-1"
    aria-labelledby="email-template-discard-title"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="email-template-discard-title"><?= esc($labels['discard_title']) ?></h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc($labels['close'], 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-0"><?= esc($labels['discard']) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <?= esc($labels['keep_editing']) ?>
                </button>
                <button type="button" class="btn btn-danger" data-template-discard><?= esc($labels['leave']) ?></button>
            </div>
        </div>
    </div>
</div>
