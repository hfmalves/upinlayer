<?php
/**
 * One table with its modals. The fields come from the controller.
 *
 * @var string                    $name   Identifier of this table in the page
 * @var string                    $heading
 * @var string                    $url    Address that creates; the others start with it
 * @var array                     $fields
 * @var array                     $rows
 * @var string                    $label  Field shown when deleting
 * @var string|null               $open   Address of the pages of the records, without the id
 * @var array<string, bool>       $can
 * @var CodeIgniter\Pager\Pager|null $pager
 */
$modals = array_filter([
    'create' => $can['create'] ? [$url, 'primary', 'save'] : null,
    'edit' => $can['edit'] ? [$url . '/{id}', 'primary', 'save'] : null,
    'delete' => $can['delete'] ? [$url . '/{id}/delete', 'danger', 'delete'] : null,
]);
$icons = array_intersect_key(['edit' => 'pencil-square', 'delete' => 'trash'], $modals);
$columns = array_filter($fields, static fn (array $field): bool => !empty($field['list']));
$colors = ['active' => 'success', 'draft' => 'secondary', 'suspended' => 'warning', 'archived' => 'secondary', 'approved' => 'success',
    'accepted' => 'success', 'published' => 'success', 'registered' => 'success', 'open' => 'success', 'pending' => 'warning', 'sent' => 'primary',
    'submitted' => 'info', 'answered' => 'info', 'review' => 'info', 'rejected' => 'danger', 'recalled' => 'danger', 'failed' => 'danger'];
$shown = static fn (string $field, ?string $value): string => Modules\Catalog\Rules::text($fields[$field], $value);
$title = static fn (string $field): string => $fields[$field]['title'];
$inputs = array_filter($fields, static fn (array $field): bool => empty($field['readonly']));
// The translations come last, together by language.
$locales = array_values(array_unique(array_column(array_column($inputs, 'translation'), 1)));
?>
<section class="card ah-card ah-data-panel ah-data-showcase w-100 mb-3">
    <header class="card-header ah-card-heading py-2 px-3 align-items-center">
        <h2 class="h5 mb-0"><?= esc($heading) ?></h2>
        <?php if (isset($modals['create'])): ?>
            <button
                type="button"
                class="btn btn-sm btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#<?= $name ?>-create-modal"
            >
                <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Catalog.create')) ?>
            </button>
        <?php endif ?>
    </header>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle ah-table w-100 mb-0">
                <thead>
                    <tr>
                        <?php foreach ($columns as $field => $unused): ?>
                            <th scope="col"><?= esc($title($field)) ?></th>
                        <?php endforeach ?>
                        <th scope="col" class="text-end"><?= esc(lang('Catalog.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        // Only what the modals need: the names are the ones of the fields.
                        $record = ['id' => (int) $row['id'], 'record_label' => $shown($label, $row[$label])];
                        foreach ($fields as $field => $unused) {
                            $record[$field] = isset($fields[$field]['options']) ? $row[$field] : $shown($field, $row[$field]);
                        }
                        $record = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                        ?>
                        <tr>
                            <?php foreach ($columns as $field => $unused): $value = $shown($field, $row[$field]); ?>
                                <td class="text-break py-2" style="min-width: 7rem">
                                    <?php if ($field === 'status'): ?>
                                        <span class="badge text-bg-<?= $fields[$field]['colors'][$row[$field]] ?? $colors[$row[$field]] ?? 'secondary' ?>"><?= esc($value) ?></span>
                                    <?php elseif ($open !== null && $field === $label): ?>
                                        <a href="<?= $open . '/' . (int) $row['id'] ?>"><?= esc($value) ?></a>
                                    <?php else: ?>
                                        <?= $value === '' ? '—' : esc($value) ?>
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                            <td class="py-2">
                                <div class="d-flex justify-content-end gap-1">
                                    <?php foreach ($icons as $action => $icon): ?>
                                        <?php $text = esc(lang('Catalog.' . $action), 'attr'); ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-<?= $action === 'delete' ? 'danger' : 'secondary' ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#<?= $name ?>-<?= $action ?>-modal"
                                            data-record="<?= esc($record) ?>"
                                            title="<?= $text ?>"
                                            aria-label="<?= $text ?>"
                                        >
                                            <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i>
                                        </button>
                                    <?php endforeach ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="<?= count($columns) + 1 ?>" class="text-center ah-muted py-4"><?= esc(lang('Catalog.empty')) ?></td>
                        </tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
        <?= $pager ? view('layouts/partials/pager', ['pager' => $pager], ['saveData' => false]) : '' ?>
    </div>
</section>
<?php foreach ($modals as $action => [$address, $color, $button]): $modal = "{$name}-{$action}"; ?>
    <div
        class="modal fade"
        id="<?= $modal ?>-modal"
        data-clear-on-close
        tabindex="-1"
        aria-labelledby="<?= $modal ?>-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable<?= $action === 'delete' ? '' : ' modal-lg' ?>">
            <form
                class="modal-content"
                method="post"
                action="<?= $address ?>"
                data-record-action="<?= $address ?>"
                autocomplete="off"
                novalidate
            >
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="<?= $modal ?>-title">
                        <?= esc(lang('Catalog.' . $action)) ?> · <?= esc($heading) ?>
                    </h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Catalog.cancel'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body">
                    <?php if ($action === 'delete'): ?>
                        <p class="fw-semibold text-break mb-2" data-record-text="record_label"></p>
                        <p class="mb-0"><?= esc(lang('Catalog.delete_help')) ?></p>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php $language = null; foreach ($inputs as $field => $options): ?>
                                <?php if (isset($options['translation']) && $options['translation'][1] !== $language): ?>
                                    <?php if ($language === null): ?>
                                        <section
                                            class="col-12"
                                            data-translations
                                            data-full="<?= esc(lang('Catalog.translation_full'), 'attr') ?>"
                                            data-partial="<?= esc(lang('Catalog.translation_partial'), 'attr') ?>"
                                            data-empty="<?= esc(lang('Catalog.translation_empty'), 'attr') ?>"
                                        >
                                            <div class="border-top pt-3">
                                                <h3 class="h6 mb-1"><i class="bi bi-translate" aria-hidden="true"></i> <?= esc(lang('Catalog.translations')) ?></h3>
                                                <p class="small ah-muted mb-2"><?= esc(lang('Catalog.translations_help')) ?></p>
                                                <?= view('Modules\Catalog\Views\languages', ['id' => $modal, 'locales' => $locales, 'state' => true], ['saveData' => false]) ?>
                                                <div class="tab-content">
                                    <?php else: ?>
                                        </div></div>
                                    <?php endif ?>
                                    <?php $first = $language === null; $language = $options['translation'][1]; ?>
                                    <div class="tab-pane<?= $first ? ' show active' : '' ?>" id="<?= "{$modal}-{$language}" ?>" role="tabpanel" aria-labelledby="<?= "{$modal}-{$language}" ?>-tab"><div class="row g-3">
                                <?php endif ?>
                                <?php
                                $type = $options['type'] ?? 'text';
                                $required = !empty($options['required']);
                                $common = 'name="' . $field . '"' . ($required ? ' aria-required="true"' : '')
                                    . (isset($options['translation']) ? ' data-translates="' . $options['translation'][0] . '"' : '');
                                // The button above already says the language.
                                $caption = isset($options['translation']) ? $title($options['translation'][0]) : $title($field);
                                $brings = $options['brings'] ?? [];
                                $limit = isset($options['max']) ? ' maxlength="' . $options['max'] . '"' : '';
                                ?>
                                <div class="<?= empty($options['wide']) && !isset($options['translation']) ? 'col-md-6' : 'col-12' ?>"<?= isset($options['groups']) ? ' data-groups="' . implode(',', $options['groups']) . '"' : '' ?><?= isset($options['when']) ? ' data-when="' . $options['when'][0] . '" data-values="' . implode(',', $options['when'][1]) . '"' : '' ?>>
                                    <?php if ($type === 'checks'): ?>
                                        <fieldset data-checks="<?= $field ?>">
                                            <legend class="fs-6 fw-semibold mb-1"><?= esc($title($field)) ?></legend>
                                            <?php foreach ($options['options'] as $value => $text): ?>
                                                <label class="form-check form-check-inline">
                                                    <input type="checkbox" class="form-check-input" name="<?= $field ?>[]" value="<?= (int) $value ?>">
                                                    <span class="form-check-label"><?= esc($text) ?></span>
                                                </label>
                                            <?php endforeach ?>
                                        </fieldset>
                                    <?php else: ?>
                                    <label class="ah-field w-100">
                                        <span><?= esc($caption) ?><?= $required ? ' <span class="text-danger" aria-hidden="true">*</span>' : '' ?></span>
                                        <?php if ($type === 'select'): ?>
                                            <select class="form-select" <?= $common ?>>
                                                <?php if (!isset($options['default'])): ?>
                                                    <option value=""><?= esc(lang('Catalog.choose')) ?></option>
                                                <?php endif ?>
                                                <?php foreach ($options['options'] as $value => $text): ?>
                                                    <option value="<?= esc($value, 'attr') ?>"<?= (string) $value === ($options['default'] ?? '') ? ' selected' : '' ?><?= !empty($brings[$value]) ? ' data-groups="' . $brings[$value] . '"' : '' ?>><?= esc($text) ?></option>
                                                <?php endforeach ?>
                                            </select>
                                        <?php elseif ($type === 'textarea'): ?>
                                            <textarea class="form-control" rows="3" <?= $common . $limit ?>></textarea>
                                        <?php else: ?>
                                            <input type="<?= $type ?>" class="form-control" <?= $common . $limit ?><?= $type === 'password' ? ' autocomplete="new-password"' : '' ?><?= isset($options['help']) ? ' placeholder="' . esc($options['help'], 'attr') . '"' : '' ?><?= isset($options['default']) ? ' value="' . esc($options['default'], 'attr') . '"' : '' ?>>
                                        <?php endif ?>
                                    </label>
                                    <?php endif ?>
                                    <?php if (isset($options['note'])): ?>
                                        <div class="small ah-muted mt-1"><?= esc($options['note']) ?></div>
                                    <?php endif ?>
                                </div>
                            <?php endforeach ?>
                            <?= $language === null ? '' : '</div></div></div></div></section>' ?>
                        </div>
                    <?php endif ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Catalog.cancel')) ?>
                    </button>
                    <button class="btn btn-<?= $color ?>"><?= esc(lang('Catalog.' . $button)) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach ?>
