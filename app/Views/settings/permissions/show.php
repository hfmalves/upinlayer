<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
    .permission-matrix {
        table-layout: fixed;
        min-width: 34rem;
    }
    .permission-matrix th {
        width: 20%;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$text = lang('Admin/AccessGroups.ui');
$labels = lang('Admin/UserAdmin.ui');
$mayEdit = auth_can('settings.permissions.update');
$canEdit = $mayEdit && $locked === null;
$actions = ['view', 'create', 'update', 'delete'];
$listUrl = site_url('settings/permissions');
?>
<?= view('layouts/partials/page_heading', ['heading' => $group['name'], 'parent' => [$listUrl, lang('Admin/Settings.access_groups')]], ['saveData' => false]) ?>
<?php if ($mayEdit && $locked): ?>
    <div class="alert alert-info" role="note">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= esc($labels[$locked]) ?>
    </div>
<?php endif ?>
<form
    method="post"
    action="<?= site_url('settings/permissions/groups/' . (int) $group['id'] . '/rules') ?>"
    id="group-rules"
    data-save-error="<?= esc($labels['save_error'], 'attr') ?>"
>
    <?= csrf_field() ?>
    <div class="row g-3 align-items-start">
        <div class="col-lg-8">
            <fieldset class="ah-stack"<?= $canEdit ? '' : ' disabled' ?>>
                <?php foreach ($permissions as $key => $module): ?>
                    <section class="card ah-card" data-module>
                        <div class="card-header ah-card-heading align-items-center">
                            <div>
                                <h2><?= esc($module['name']) ?></h2>
                                <p class="small ah-muted mb-0">
                                    <span data-module-count></span> <?= esc($text['allowed']) ?>
                                </p>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    role="switch"
                                    id="module-<?= esc($key, 'attr') ?>"
                                    data-module-all
                                >
                                <label class="form-check-label" for="module-<?= esc($key, 'attr') ?>">
                                    <?= esc($text['all']) ?>
                                </label>
                            </div>
                        </div>
                        <div class="table-responsive overflow-y-hidden">
                            <table class="table table-hover align-middle ah-table permission-matrix mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col"><?= esc($labels['area']) ?></th>
                                        <?php foreach ($actions as $action): ?>
                                            <th scope="col" class="text-center"><?= esc($labels[$action]) ?></th>
                                        <?php endforeach ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($module['rows'] as $row): ?>
                                        <tr>
                                            <td><strong><?= esc($row['name']) ?></strong></td>
                                            <?php foreach ($actions as $action): $permission = $row['actions'][$action] ?? null; ?>
                                            <td class="text-center">
                                                <?php if ($permission): ?>
                                                    <div class="form-check form-switch d-inline-block mb-0">
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input"
                                                            role="switch"
                                                            name="permissions[]"
                                                            value="<?= (int) $permission['id'] ?>"<?= ($rules[(int) $permission['id']] ?? 0) === 1 ? ' checked' : '' ?>
                                                            aria-label="<?= esc($row['name'] . ' — ' . $labels[$action], 'attr') ?>"
                                                        >
                                                    </div>
                                                <?php else: ?>
                                                    <span class="ah-muted">—</span>
                                                <?php endif ?>
                                            </td>
                                        <?php endforeach ?>
                                    </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php endforeach ?>
                <?php if (!$permissions): ?>
                    <section class="card ah-card">
                        <div class="card-body ah-muted"><?= esc($labels['no_permissions']) ?></div>
                    </section>
                <?php endif ?>
            </fieldset>
        </div>
        <div class="col-lg-4">
            <section class="card ah-card">
                <div class="card-header ah-card-heading align-items-center">
                    <div>
                        <h2><?= esc($text['summary']) ?></h2>
                    </div>
                    <span
                        class="badge rounded-pill ah-tag ah-tag-<?= (int) $group['is_active'] ? 'success' : 'warning' ?>"
                    ><?= esc(lang((int) $group['is_active'] ? 'Common.active' : 'Common.inactive')) ?></span>
                </div>
                <div class="card-body">
                    <p class="ah-muted text-break">
                        <?= esc(($group['description'] ?? '') ?: $text['no_description']) ?>
                    </p>
                    <div class="d-flex justify-content-between mb-3">
                        <span><?= esc(lang('Admin/Settings.permissions')) ?></span><strong data-total-count></strong>
                    </div>
                    <p class="fw-semibold mb-2">
                        <?= count($members) ?> <?= esc($text[count($members) === 1 ? 'member' : 'members']) ?>
                    </p>
                    <?php foreach (array_slice($members, 0, 6) as $member): ?>
                        <div class="ah-table-person mb-2">
                            <span class="ah-avatar ah-avatar-blue" aria-hidden="true"><?= esc($initials($member)) ?></span> <span class="text-break"><?= esc($member) ?></span>
                        </div>
                    <?php endforeach ?>
                    <?php if (count($members) > 6): ?>
                        <p class="small ah-muted mb-2">+ <?= count($members) - 6 ?></p>
                    <?php endif ?>
                    <?php if ($canEdit): ?>
                        <button type="submit" class="btn btn-primary w-100 mt-2">
                            <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('Admin/Settings.save_permissions')) ?>
                        </button>
                    <?php endif ?>
                    <a class="btn btn-outline-secondary w-100 mt-2" href="<?= $listUrl ?>" data-group-back><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= esc($text['back']) ?></a>
                </div>
            </section>
        </div>
    </div>
</form>
<?= view('layouts/partials/discard_modal', ['leaveUrl' => $listUrl], ['saveData' => false]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/permission-groups.js') ?>?v=3"></script>
<?= $this->endSection() ?>
