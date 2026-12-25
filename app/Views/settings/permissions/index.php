<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$text = lang('Admin/AccessGroups.ui');
$canCreate = auth_can('settings.permissions.create');
$canEdit = auth_can('settings.permissions.update');
$canDelete = auth_can('settings.permissions.delete');
?>
<div id="page-content" data-save-error="<?= esc(lang('Admin/UserAdmin.ui.save_error'), 'attr') ?>">
<?= view('layouts/partials/page_heading', ['heading' => lang('Admin/Settings.access_groups')], ['saveData' => false]) ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="ah-muted mb-0"><?= esc(lang('Admin/Settings.access_groups_description')) ?></p>
    <?php if ($canCreate): ?>
        <button
            type="button"
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#group-form-modal"
            data-group-action="<?= site_url('settings/permissions/groups') ?>"
        >
            <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Admin/Settings.new_group')) ?>
        </button>
    <?php endif ?>
</div>
<?php if (!$groups): ?>
    <section class="card ah-card">
        <div class="card-body text-center ah-muted py-5"><?= esc($text['empty']) ?></div>
    </section>
<?php endif ?>
<div class="row g-3" id="access-groups">
    <?php
    foreach ($groups as $group): $id = (int) $group['id'];
    $members = $membersByGroup[$id] ?? [];
    $allowed = $allowedCounts[$id] ?? 0;
    $url = site_url('settings/permissions/groups/' . $id);
    ?>
    <div class="col-md-6 col-xl-4">
        <article class="ah-project-card d-flex flex-column" data-group="<?= $id ?>">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <span class="badge rounded-pill ah-tag ah-tag-<?= (int) $group['is_active'] ? 'success' : 'warning' ?>"><?= esc(lang((int) $group['is_active'] ? 'Common.active' : 'Common.inactive')) ?></span>
                <?php if ((int) $group['is_system']): ?>
                    <span class="ah-muted small"><i class="bi bi-lock" aria-hidden="true"></i> <?= esc(lang('Admin/Settings.system')) ?></span>
                <?php endif ?>
            </div>
            <h3 class="text-break"><a href="<?= $url ?>"><?= esc($group['name']) ?></a></h3>
            <p class="text-break"><?= esc(($group['description'] ?? '') ?: $text['no_description']) ?></p>
            <div class="mt-auto">
                <div class="ah-project-progress">
                    <span><?= esc(lang('Admin/Settings.permissions')) ?></span><b><?= $allowed ?> / <?= $permissionCount ?></b>
                </div>
                <progress
                    value="<?= $allowed ?>"
                    max="<?= max(1, $permissionCount) ?>"
                    aria-label="<?= esc(lang('Admin/Settings.permissions') . ': ' . $group['name'], 'attr') ?>"
                >
                </progress>
                <div class="d-flex align-items-center gap-1 my-3 small">
                    <?php foreach (array_slice($members, 0, 4) as $member): ?>
                        <span class="ah-avatar ah-avatar-blue" title="<?= esc($member, 'attr') ?>" aria-hidden="true"><?= esc($initials($member)) ?></span>
                    <?php endforeach ?>
                    <span class="ah-muted ms-1"><?= count($members) ?> <?= esc($text[count($members) === 1 ? 'member' : 'members']) ?></span>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-primary flex-grow-1" href="<?= $url ?>"><i class="bi bi-shield-check" aria-hidden="true"></i> <?= esc(lang('Admin/Settings.permissions')) ?></a>
                    <?php if ($canEdit): ?>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="modal"
                            data-bs-target="#group-form-modal"
                            data-group-action="<?= $url ?>/update"
                            data-group-name="<?= esc($group['name'], 'attr') ?>"
                            data-group-description="<?= esc($group['description'] ?? '', 'attr') ?>"
                            data-group-active="<?= (int) $group['is_active'] ?>"
                        >
                            <i class="bi bi-pencil" aria-hidden="true"></i> <?= esc($text['edit']) ?>
                        </button>
                    <?php endif ?>
                    <?php if ($canDelete && !(int) $group['is_system']): ?>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#group-delete-modal"
                            data-group-action="<?= $url ?>/delete"
                            data-group-name="<?= esc($group['name'], 'attr') ?>"
                            aria-label="<?= esc(lang('Admin/Settings.delete_group') . ': ' . $group['name'], 'attr') ?>"<?= $members ? ' disabled title="' . esc($text['has_members'], 'attr') . '"' : '' ?>
                        >
                            <i class="bi bi-trash" aria-hidden="true"></i>
                        </button>
                    <?php endif ?>
                </div>
            </div>
        </article>
    </div>
    <?php endforeach ?>
</div>
<?php if ($canCreate || $canEdit): ?>
    <div
        class="modal fade"
        id="group-form-modal"
        tabindex="-1"
        aria-labelledby="group-form-title"
        aria-hidden="true"
        data-clear-on-close
        data-title-new="<?= esc(lang('Admin/Settings.new_group'), 'attr') ?>"
        data-title-edit="<?= esc($text['edit_group'], 'attr') ?>"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="group-form-title"></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc($text['cancel'], 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <label class="ah-field">
                        <span><?= esc(lang('Common.name')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                        <input type="text" class="form-control" name="name" maxlength="120" aria-required="true">
                    </label>
                    <label class="ah-field">
                        <span><?= esc(lang('Common.description')) ?></span>
                        <textarea class="form-control" name="description" rows="3" maxlength="1000"></textarea>
                    </label>
                    <div class="form-check form-switch" data-group-status>
                        <input
                            type="checkbox"
                            class="form-check-input"
                            role="switch"
                            id="group-active"
                            name="is_active"
                            value="1"
                        >
                        <label class="form-check-label" for="group-active"><?= esc(lang('Common.active')) ?></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc($text['cancel']) ?>
                    </button>
                    <button type="submit" class="btn btn-primary"><?= esc(lang('Admin/Settings.save_group')) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
<?php if ($canDelete): ?>
    <div
        class="modal fade"
        id="group-delete-modal"
        tabindex="-1"
        aria-labelledby="group-delete-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="group-delete-title">
                        <?= esc(lang('Admin/Settings.delete_group')) ?>
                    </h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc($text['cancel'], 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-1 fw-semibold text-break" data-group-label></p>
                    <p class="mb-0"><?= esc($text['delete_help']) ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc($text['cancel']) ?>
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <?= esc(lang('Admin/Settings.delete_group')) ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/permission-groups.js') ?>?v=3"></script>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=5"></script>
<?= $this->endSection() ?>
