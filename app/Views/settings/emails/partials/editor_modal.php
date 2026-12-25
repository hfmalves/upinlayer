<div
    class="modal fade"
    id="email-template-modal"
    x-ref="templateModal"
    tabindex="-1"
    aria-labelledby="email-template-title"
    aria-hidden="true"
>
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5
                        id="email-template-title"
                        class="modal-title"
                        x-text="current ? current.name : labels.email_templates"
                    ></h5><small class="text-muted" x-text="current ? current.code : ''"></small>
                </div>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    x-bind:disabled="busy"
                    aria-label="<?= esc($labels['close'], 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs nav-tabs-custom mb-3" role="tablist">
                    <template x-for="locale in Object.keys(variants)" x-bind:key="locale">
                        <li class="nav-item" role="presentation">
                            <button
                                type="button"
                                class="nav-link"
                                role="tab"
                                x-bind:class="{'active': editorLocale === locale}"
                                x-bind:aria-selected="editorLocale === locale"
                                x-on:click="switchTemplateLocale(locale)"
                                x-bind:disabled="busy"
                                x-text="languageName(locale)"
                            >
                            </button>
                        </li>
                    </template>
                </ul>
                <p
                    class="text-muted small"
                    x-show="current && current.source === 'settings'"
                    x-text="labels.legacy_note"
                ></p>
                <template x-if="variants[editorLocale]">
                    <div>
                        <div class="row">
                            <div class="col-md-9 mb-3">
                                <label class="form-label" for="template-subject"><?= esc($labels['subject']) ?></label>
                                <input
                                    id="template-subject"
                                    x-ref="subject"
                                    class="form-control"
                                    type="text"
                                    maxlength="255"
                                    x-model="variants[editorLocale].subject"
                                    x-on:focus="variableTarget = 'subject'"
                                    x-bind:disabled="busy || !config.canEdit"
                                >
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label d-block"><?= esc($labels['state']) ?></label>
                                <div class="form-check form-switch mt-2">
                                    <input
                                        id="template-active"
                                        class="form-check-input"
                                        type="checkbox"
                                        x-model="variants[editorLocale].is_active"
                                        x-bind:disabled="busy || !config.canEdit"
                                    >
                                    <label class="form-check-label" for="template-active">
                                        <?= esc($labels['active_template']) ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <label class="form-label"><?= esc($labels['available_variables']) ?></label>
                        <div class="d-flex flex-wrap gap-2 mb-1">
                            <template x-for="variable in variants[editorLocale].variables" x-bind:key="variable">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-light"
                                    x-on:click="insertVariable(variable)"
                                    x-bind:disabled="busy || !config.canEdit"
                                >
                                    <code x-text="'{{' + variable + '}}'"></code>
                                </button>
                            </template>
                        </div>
                        <small class="text-muted d-block mb-3"><?= esc($labels['variables_hint']) ?></small>
                    </div>
                </template>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <label class="form-label mb-0"><?= esc($labels['content']) ?></label>
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary"
                        x-on:click="previewVisible = !previewVisible; refreshPreview()"
                        x-bind:aria-pressed="previewVisible"
                    >
                        <?= esc($labels['preview']) ?>
                    </button>
                </div>
                <div x-ignore>
                    <textarea id="email-template-editor"></textarea>
                </div>
                <small class="text-muted d-block mt-2"><?= esc($labels['format_help']) ?></small>
                <iframe
                    class="email-preview mt-3"
                    x-show="previewVisible"
                    x-bind:srcdoc="previewHtml"
                    sandbox=""
                    title="<?= esc($labels['preview'], 'attr') ?>"
                    x-cloak
                ></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" x-bind:disabled="busy">
                    <?= esc($labels['close']) ?>
                </button>
                <button
                    type="button"
                    class="btn btn-primary"
                    x-on:click="saveTemplate()"
                    x-show="config.canEdit"
                    x-bind:disabled="busy || !editorReady"
                >
                    <span class="spinner-border spinner-border-sm me-1" x-show="busy" x-cloak></span><i class="bx bx-save me-1" x-show="!busy"></i><?= esc($labels['save_all']) ?>
                </button>
            </div>
        </div>
    </div>
</div>
