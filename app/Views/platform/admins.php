<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array $admins
 * @var int $ownId Who is signed in, who cannot deactivate the own account
 */
$labels = lang('Admin/UserAdmin.ui');
$url = site_url('admin/admins');
$modals = [
    'create' => ['', 'primary', ''],
    'activate' => ['/{id}/status', 'primary', '1'],
    'deactivate' => ['/{id}/status', 'danger', '0'],
];
?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<section class="card ah-card ah-data-panel">
    <div class="card-header ah-card-heading align-items-center">
        <div>
            <h2><?= esc(lang('Admins.list')) ?></h2>
            <p class="small ah-muted mb-0"><?= esc(lang('Admins.help')) ?></p>
        </div>
        <button
            type="button"
            class="btn btn-sm btn-primary text-nowrap"
            data-bs-toggle="modal"
            data-bs-target="#admin-create-modal"
        >
            <i class="bi bi-person-plus" aria-hidden="true"></i> <?= esc(lang('Admins.create')) ?>
        </button>
    </div>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle ah-table w-100 mb-0">
                <thead>
                    <tr>
                        <th scope="col"><?= esc($labels['name']) ?></th>
                        <th scope="col"><?= esc($labels['status']) ?></th>
                        <th scope="col"><?= esc($labels['last_login_at']) ?></th>
                        <th scope="col" class="text-end"><?= esc($labels['actions']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <?php
                        $id = (int) $admin['id'];
                        $active = (bool) $admin['status'];
                        $action = $active ? 'deactivate' : 'activate';
                        $name = esc(lang('Admins.' . $action), 'attr');
                        $data = json_encode(['id' => $id, 'name' => $admin['name'], 'email' => $admin['email']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                        ?>
                        <tr>
                            <td class="py-2">
                                <strong class="text-break"><?= esc($admin['name']) ?></strong>
                                <?php if ($id === $ownId): ?>
                                    <span class="small ah-muted">(<?= esc(lang('Admins.you')) ?>)</span>
                                <?php endif ?>
                                <small class="d-block ah-muted text-break"><?= esc($admin['email']) ?></small>
                            </td>
                            <td class="py-2">
                                <span class="badge rounded-pill ah-tag ah-tag-<?= $active ? 'success' : 'danger' ?> w-100 text-center justify-content-center"><?= esc($labels[$active ? 'active' : 'inactive']) ?></span>
                            </td>
                            <td class="text-nowrap py-2">
                                <?= esc($admin['last_login_at'] ? platform_date($admin['last_login_at'], true) : lang('Platform.never_signed_in')) ?>
                            </td>
                            <td class="py-2">
                                <div class="d-flex justify-content-end gap-1">
                                    <?php if ($active && !$admin['last_login_at'] && $id !== $ownId): ?>
                                        <form method="post" action="<?= $url . '/' . $id ?>/invite">
                                            <?= csrf_field() ?>
                                            <button
                                                class="btn btn-sm btn-outline-primary"
                                                title="<?= esc(lang('Platform.resend'), 'attr') ?>"
                                                aria-label="<?= esc(lang('Platform.resend'), 'attr') ?>"
                                            >
                                                <i class="bi bi-envelope" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php endif ?>
                                    <?php if ($id === $ownId): ?>
                                        <a
                                            class="btn btn-sm btn-outline-secondary"
                                            href="<?= site_url('admin/account') ?>"
                                            title="<?= esc(lang('Shell.profile'), 'attr') ?>"
                                            aria-label="<?= esc(lang('Shell.profile'), 'attr') ?>"
                                        ><i class="bi bi-pencil-square" aria-hidden="true"></i></a>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-<?= $active ? 'danger' : 'secondary' ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#admin-<?= $action ?>-modal"
                                            data-person-values="<?= esc($data) ?>"
                                            title="<?= $name ?>"
                                            aria-label="<?= $name ?>"
                                        >
                                            <i class="bi bi-person-<?= $active ? 'dash' : 'check' ?>" aria-hidden="true"></i>
                                        </button>
                                    <?php endif ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php foreach ($modals as $action => [$path, $color, $status]): ?>
    <div
        class="modal fade"
        id="admin-<?= $action ?>-modal"
        data-clear-on-close
        tabindex="-1"
        aria-labelledby="admin-<?= $action ?>-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form
                class="modal-content"
                method="post"
                action="<?= $url . $path ?>"
                data-person-action="<?= $url . $path ?>"
                autocomplete="off"
                novalidate
            >
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="admin-<?= $action ?>-title"><?= esc(lang('Admins.' . $action)) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <?php if ($status === ''): ?>
                        <?php foreach (['name' => 'text', 'email' => 'email'] as $field => $type): ?>
                            <label class="ah-field">
                                <span><?= esc(lang('Platform.' . $field)) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                                <input
                                    type="<?= $type ?>"
                                    class="form-control"
                                    name="<?= $field ?>"
                                    maxlength="150"
                                    aria-required="true"
                                >
                            </label>
                        <?php endforeach ?>
                    <?php else: ?>
                        <input type="hidden" name="status" value="<?= $status ?>">
                        <p class="fw-semibold text-break mb-0" data-person-name></p>
                    <?php endif ?>
                    <label class="ah-field">
                        <span><?= esc(lang('Admins.your_password')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                        <input
                            type="password"
                            class="form-control"
                            name="current_password"
                            autocomplete="current-password"
                            aria-required="true"
                        >
                    </label>
                    <p class="small ah-muted mb-0"><?= esc(lang('Admins.' . $action . '_help')) ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Platform.cancel')) ?>
                    </button>
                    <button class="btn btn-<?= $color ?>">
                        <?= esc(lang('Admins.' . $action)) ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/company-people.js') ?>?v=1"></script>
<?= $this->endSection() ?>
