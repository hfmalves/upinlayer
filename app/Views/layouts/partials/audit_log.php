<?php
/**
 * Action log with filters, shared by the companies and the platform. Same table as the users page.
 * @var array $logs, $filters
 * @var CodeIgniter\Pager\Pager $pager
 * @var string $action Page address
 * @var array<int, string>|null $companies Names by id, only in the platform
 */
$companies ??= null;
$ui = lang('Admin/UserAdmin.ui');
$columns = ['date' => 'date', 'company' => 'company', 'who' => 'who', 'action' => 'action', 'record' => 'record', 'entity' => 'type'];
if ($companies === null) {
    unset($columns['company']);
}
$link = static function (array $changes) use ($action, $filters): string {
    $query = array_filter($changes + $filters, static fn ($value): bool => (string) $value !== '');

    return esc($action . '?' . http_build_query($query));
};
$options = ['action' => audit_options('actions'), 'entity' => audit_options('entities')];
if ($companies === null) {
    $options['entity'] = array_diff_key($options['entity'], array_flip(App\Services\AuditService::PLATFORM_ENTITIES));
} else {
    $options['company'] = ['platform' => lang('Audit.platform')] + $companies;
}
$total = $pager->getTotal();
$page = $pager->getCurrentPage();
$pages = max(1, $pager->getPageCount());
$first = $logs ? ($page - 1) * $filters['size'] + 1 : 0;
$last = $logs ? $first + count($logs) - 1 : 0;
$tone = static fn (string $name): string => match (true) {
    in_array($name, ['create', 'activated', 'login', 'invite_sent'], true) => 'success',
    in_array($name, ['delete', 'deactivated', 'login_blocked'], true) => 'danger',
    default => 'warning',
};
?>
<form
    method="get"
    action="<?= esc($action, 'attr') ?>"
    class="card ah-card ah-data-panel ah-data-showcase w-100"
    id="audit-log"
>
    <header class="card-header ah-card-heading py-2 px-3 align-items-center">
        <div>
            <h2 class="h5 mb-1"><?= esc(lang('Audit.list')) ?></h2>
            <p class="small mb-0 ah-muted"><?= esc(lang('Audit.help')) ?></p>
        </div>
        <div class="ah-actions gap-2 align-items-center">
            <button
                type="submit"
                class="btn btn-sm btn-outline-secondary"
                data-audit-refresh
                aria-label="<?= esc($ui['refresh'], 'attr') ?>"
            >
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            </button>
            <a class="btn btn-sm btn-outline-secondary" href="<?= $link(['export' => 1]) ?>" data-audit-part="export">
                <i class="bi bi-download" aria-hidden="true"></i> <?= esc($ui['export']) ?>
            </a>
        </div>
    </header>
    <div class="card-body p-2">
        <div class="alert alert-danger" data-audit-error role="alert" hidden><?= esc(lang('Audit.load_error')) ?></div>
        <div data-audit-part="order" hidden>
            <input type="hidden" name="sort" value="<?= esc($filters['sort'], 'attr') ?>">
            <input type="hidden" name="dir" value="<?= esc($filters['dir'], 'attr') ?>">
        </div>
        <div class="dt-container w-100">
            <div class="row align-items-center gx-2 gy-0 mx-0 mt-0">
                <div class="col-12 col-md-6">
                    <div class="dt-search">
                        <label for="audit-search"><?= esc($ui['search']) ?></label>
                        <input
                            id="audit-search"
                            type="search"
                            class="form-control form-control-sm py-1 px-2 w-auto"
                            name="q"
                            data-audit-filter
                            value="<?= esc($filters['q'], 'attr') ?>"
                            placeholder="<?= esc($ui['search'], 'attr') ?>"
                            title="<?= esc(lang('Audit.search'), 'attr') ?>"
                        >
                    </div>
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= esc($action, 'attr') ?>" data-audit-clear>
                        <i class="bi bi-eraser" aria-hidden="true"></i> <?= esc($ui['clear_filters']) ?>
                    </a>
                </div>
            </div>
            <div class="table-responsive overflow-y-hidden w-100">
                <table class="table table-sm table-hover align-middle ah-table ah-interactive-table w-100 mb-0">
                    <caption class="visually-hidden"><?= esc(lang('Audit.title')) ?></caption>
                    <thead>
                        <tr data-audit-part="heading">
                            <?php foreach ($columns as $field => $label): ?>
                                <?php
                                $selected = $filters['sort'] === $field;
                                $ascending = $filters['dir'] === 'asc';
                                $sortIcon = !$selected ? 'bi-arrow-down-up' : ($ascending ? 'bi-sort-down' : 'bi-sort-up');
                                ?>
                                <th
                                    scope="col"
                                    aria-sort="<?= !$selected ? 'none' : ($ascending ? 'ascending' : 'descending') ?>"
                                >
                                    <a
                                        class="btn btn-sm p-0 border-0 rounded-0 text-start w-100 d-flex align-items-center justify-content-between gap-2"
                                        href="<?= $link(['sort' => $field, 'dir' => $selected && $ascending ? 'desc' : 'asc']) ?>"
                                        data-audit-link="<?= $field ?>"
                                    >
                                        <?= esc(lang('Audit.' . $label)) ?>
                                        <i class="bi <?= $sortIcon ?> opacity-50" aria-hidden="true"></i>
                                    </a>
                                </th>
                            <?php endforeach ?>
                            <th scope="col" class="text-end"><?= esc(lang('Audit.details')) ?></th>
                        </tr>
                        <tr class="ah-column-filters">
                            <?php foreach ($columns as $field => $label): ?>
                                <td>
                                    <?php if ($field === 'date'): ?>
                                        <div class="d-flex gap-1">
                                            <?php foreach (['from', 'to'] as $limit): ?>
                                                <input
                                                    type="date"
                                                    class="form-control form-control-sm py-1 px-2"
                                                    name="<?= $limit ?>"
                                                    data-audit-filter
                                                    value="<?= esc($filters[$limit], 'attr') ?>"
                                                    aria-label="<?= esc(lang('Audit.' . $limit), 'attr') ?>"
                                                    title="<?= esc(lang('Audit.' . $limit), 'attr') ?>"
                                                >
                                            <?php endforeach ?>
                                        </div>
                                    <?php elseif (isset($options[$field])): ?>
                                        <select
                                            class="form-select form-select-sm py-1 ps-2"
                                            name="<?= $field ?>"
                                            data-audit-filter
                                            aria-label="<?= esc(lang('Audit.' . $label), 'attr') ?>"
                                        >
                                            <option value=""><?= esc($ui['all']) ?></option>
                                            <?php foreach ($options[$field] as $value => $text): ?>
                                                <option
                                                    value="<?= esc((string) $value, 'attr') ?>"<?= $filters[$field] === (string) $value ? ' selected' : '' ?>
                                                ><?= esc($text) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    <?php else: ?>
                                        <input
                                            type="search"
                                            class="form-control form-control-sm py-1 px-2"
                                            name="<?= $field ?>"
                                            data-audit-filter
                                            value="<?= esc($filters[$field], 'attr') ?>"
                                            placeholder="<?= esc($ui['filter'], 'attr') ?>"
                                            aria-label="<?= esc(lang('Audit.' . $label), 'attr') ?>"
                                        >
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody data-audit-part="rows" aria-live="polite">
                    <?php foreach ($logs as $log): $changes = json_decode((string) $log['changes'], true) ?: []; ?>
                    <tr>
                        <td class="text-nowrap"><?= esc(platform_date($log['created_at'], true)) ?></td>
                        <?php if ($companies !== null): ?>
                            <td>
                                <?= esc(audit_company($log, $companies)) ?>
                            </td>
                        <?php endif ?>
                        <td class="text-break"><?= esc(audit_actor($log, $companies !== null)) ?></td>
                        <td>
                            <span class="w-100 text-center justify-content-center badge rounded-pill ah-tag ah-tag-<?= $tone($log['action']) ?>"><?= esc(audit_label('actions', $log['action'])) ?></span>
                        </td>
                        <td class="text-break" style="min-width: 10rem">
                            <?= esc($log['label'] ?? '—') ?>
                        </td>
                        <td><?= esc(audit_label('entities', $log['entity'])) ?></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" data-audit-open>
                                <i class="bi bi-eye" aria-hidden="true"></i> <?= esc(lang('Audit.view')) ?>
                            </button>
                            <template>
                                <dl class="row mb-3 small">
                                    <?php foreach (['date' => platform_date($log['created_at'], true), 'who' => audit_actor($log, $companies !== null), 'action' => audit_label('actions', $log['action']), 'record' => ($log['label'] ?? '—') . ' · ' . audit_label('entities', $log['entity']), 'ip' => $log['actor_type'] === 'platform' && $companies === null ? '—' : ($log['ip_address'] ?? '—')] as $label => $value): ?>
                                        <dt class="col-4 fw-normal ah-muted"><?= esc(lang('Audit.' . $label)) ?></dt>
                                        <dd class="col-8 text-break"><?= esc($value) ?></dd>
                                    <?php endforeach ?>
                                </dl>
                                <?php if ($changes): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm ah-table mb-0">
                                            <thead>
                                                <tr>
                                                    <th scope="col"><?= esc(lang('Audit.field')) ?></th>
                                                    <th scope="col"><?= esc(lang('Audit.before')) ?></th>
                                                    <th scope="col"><?= esc(lang('Audit.after')) ?></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($changes as $field => $change): ?>
                                                    <tr>
                                                        <td><?= esc(audit_label('fields', (string) $field)) ?></td>
                                                        <td class="text-break"><?= esc($change[0] ?? '—') ?></td>
                                                        <td class="text-break"><?= esc($change[1] ?? '—') ?></td>
                                                    </tr>
                                                <?php endforeach ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="ah-muted mb-0"><?= esc(lang('Audit.no_changes')) ?></p>
                                <?php endif ?>
                            </template>
                        </td>
                    </tr>
                    <?php endforeach ?>
                    <?php if (!$logs): ?>
                        <tr>
                            <td colspan="<?= count($columns) + 1 ?>" class="text-center py-3 ah-muted"><?= esc(lang('Audit.empty')) ?></td>
                        </tr>
                    <?php endif ?>
                    </tbody>
                </table>
            </div>
            <div class="row align-items-center gx-2 gy-0 mx-0 mb-0">
                <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center gap-3">
                    <p class="mb-0 dt-info" data-audit-part="count" aria-live="polite">
                        <?= esc($ui['results']) ?>: <?= $total ?> · <?= $first ?>–<?= $last ?>
                    </p>
                    <label class="dt-length">
                        <?= esc($ui['show']) ?>
                        <select class="form-select form-select-sm py-1 ps-2 w-auto" name="size" data-audit-size>
                            <?php foreach ([10, 25, 50, 100] as $size): ?>
                                <option<?= $filters['size'] === $size ? ' selected' : '' ?>><?= $size ?></option>
                            <?php endforeach ?>
                        </select>
                        <?= esc($ui['entries']) ?>
                    </label>
                </div>
                <nav
                    class="col-12 col-lg-5 d-flex align-items-center justify-content-lg-end gap-2"
                    aria-label="<?= esc($ui['results'], 'attr') ?>"
                    data-audit-part="pages"
                >
                    <?php foreach (['previous' => $page - 1, 'next' => $page + 1] as $label => $target): ?>
                        <?php $exists = $target >= 1 && $target <= $pages; ?>
                        <?php if ($label === 'next'): ?>
                            <span class="small"><?= $page ?> / <?= $pages ?></span>
                        <?php endif ?>
                        <a
                            class="btn btn-sm btn-outline-secondary<?= $exists ? '' : ' disabled' ?>"
                            data-audit-link="<?= $label ?>"<?= $exists ? ' href="' . $link(['page' => $target]) . '"' : ' aria-disabled="true"' ?>
                        ><?= esc($ui[$label]) ?></a>
                    <?php endforeach ?>
                </nav>
            </div>
        </div>
    </div>
</form>
<div class="modal fade" id="audit-modal" tabindex="-1" aria-labelledby="audit-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="audit-modal-title"><?= esc(lang('Audit.details')) ?></h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc(lang('Audit.close'), 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <?= esc(lang('Audit.close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
