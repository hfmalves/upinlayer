<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
    .permission-matrix {
        table-layout: fixed;
        min-width: 50rem;
    }
    .permission-matrix th {
        width: 21.5%;
    }
    .permission-matrix th:first-child {
        width: 14%;
    }
    .permission-matrix select {
        padding-inline: .5rem 1.6rem;
        background-position: right .45rem center;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$canEdit = auth_can('settings.users.update');
$listUrl = site_url('settings/users');
$actions = ['view', 'create', 'update', 'delete'];
$dateFormat = ['en' => 'm/d/Y H:i', 'ch' => 'Y/m/d H:i'][service('request')->getLocale()] ?? 'd/m/Y H:i';
$date = static fn (?string $value): string => $value ? date($dateFormat, strtotime($value)) : '—';
$parts = preg_split('/\s+/u', trim($user['name']), -1, PREG_SPLIT_NO_EMPTY);
$initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
$modules = [];
foreach ($matrix as $row) {
    $modules[$row['module']][] = $row;
}
$tabs = ['profile' => ['bi-person', $labels['data_tab']], 'permissions' => ['bi-shield-check', $labels['permissions_tab']]];
?>
<?= view('layouts/partials/page_heading', ['heading' => $user['name'], 'parent' => [$listUrl, $labels['users_title']]], ['saveData' => false]) ?>
<script type="application/json" id="user-page-config"><?= $config ?></script>
<div class="ah-member-tabs" role="tablist" aria-label="<?= esc($labels['manage_user'], 'attr') ?>">
    <?php foreach ($tabs as $key => [$icon, $label]): $first = $key === 'profile'; ?>
    <a
        href="#<?= $key ?>"
        id="user-tab-<?= $key ?>"
        class="<?= $first ? 'active' : '' ?>"
        data-bs-toggle="pill"
        data-bs-target="#user-pane-<?= $key ?>"
        data-user-tab
        role="tab"
        aria-controls="user-pane-<?= $key ?>"
        aria-selected="<?= $first ? 'true' : 'false' ?>"<?= $first ? ' aria-current="true"' : '' ?>
    ><i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= esc($label) ?></a><?php endforeach ?>
</div>
<?php if ($canEdit && $access['note']): ?>
    <div class="alert alert-info" role="note">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= esc($labels[$access['note']]) ?>
    </div>
<?php endif ?>
<div class="row g-3 align-items-start" id="user-edit">
    <div class="col-lg-8">
        <div class="tab-content">
            <div class="tab-pane show active" id="user-pane-profile" role="tabpanel" aria-labelledby="user-tab-profile">
                <form id="user-profile-form" novalidate>
                    <fieldset class="ah-stack"<?= $canEdit && $access['profile'] ? '' : ' disabled' ?>>
                        <section class="card ah-card">
                            <div class="card-header ah-card-heading">
                                <div>
                                    <h2><?= esc($labels['profile_tab']) ?></h2>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <?php foreach (['name' => ['text', 150, true], 'email' => ['email', 150, true], 'phone' => ['tel', 50, false]] as $key => [$type, $max, $required]): ?>
                                        <div class="col-md-6">
                                            <label class="ah-field">
                                                <span><?= esc($labels[$key]) ?><?php if ($required): ?> <span class="text-danger" aria-hidden="true">*</span><?php endif ?></span>
                                                <input
                                                    type="<?= $type ?>"
                                                    class="form-control"
                                                    name="<?= $key ?>"
                                                    maxlength="<?= $max ?>"
                                                    value="<?= esc($user[$key] ?? '', 'attr') ?>"<?= $required ? ' aria-required="true"' : '' ?>
                                                >
                                            </label>
                                        </div>
                                    <?php endforeach ?>
                                    <div class="col-md-6">
                                        <label class="ah-field">
                                            <span><?= esc($labels['status']) ?></span>
                                            <select class="form-select" name="status">
                                                <option value="1"<?= $user['status'] ? ' selected' : '' ?>>
                                                    <?= esc($labels['active']) ?>
                                                </option>
                                                <option value="0"<?= $user['status'] ? '' : ' selected' ?>>
                                                    <?= esc($labels['inactive']) ?>
                                                </option>
                                            </select>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </section>
                        <section class="card ah-card">
                            <div class="card-header ah-card-heading">
                                <div>
                                    <h2><?= esc($labels['group']) ?></h2>
                                    <p class="small ah-muted mb-0"><?= esc($labels['group_help']) ?></p>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <?php
                                    foreach ($groups as $group): $selected = (int) $group['id'] === $group_id;
                                    if (!(int) $group['is_active'] && !$selected) {
                                        continue;
                                    }
                                    ?>
                                    <div class="col-md-6">
                                        <label
                                            class="ah-project-card d-flex gap-2"
                                            for="user-group-<?= (int) $group['id'] ?>"
                                        >
                                            <input
                                                type="radio"
                                                class="form-check-input flex-shrink-0"
                                                id="user-group-<?= (int) $group['id'] ?>"
                                                name="group_id"
                                                value="<?= (int) $group['id'] ?>"<?= $selected ? ' checked' : '' ?><?= $access['group'] && $group['assignable'] ? '' : ' disabled' ?>
                                            >
                                            <span class="text-break"><strong class="d-block" data-group-label><?= esc($group['name']) ?></strong><small class="ah-muted"><?= esc($group['description'] ?? '') ?></small><?php if (!(int) $group['is_active']): ?> <small class="text-danger"><?= esc($labels['inactive']) ?></small><?php endif ?></span>
                                        </label>
                                    </div>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        </section>
                    </fieldset>
                </form>
            </div>
            <div class="tab-pane" id="user-pane-permissions" role="tabpanel" aria-labelledby="user-tab-permissions">
                <form id="user-permissions-form">
                    <fieldset class="ah-stack"<?= $canEdit && $access['permissions'] ? '' : ' disabled' ?>>
                        <p class="ah-muted mb-0"><?= esc($labels['permission_help']) ?></p>
                        <?php foreach ($modules as $module => $rows): ?>
                            <section class="card ah-card">
                                <div class="card-header ah-card-heading">
                                    <div>
                                        <h2><?= esc($module) ?></h2>
                                    </div>
                                </div>
                                <div class="table-responsive overflow-y-hidden">
                                    <table class="table table-hover align-middle ah-table permission-matrix mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col"><?= esc($labels['area']) ?></th>
                                                <?php foreach ($actions as $action): ?>
                                                    <th scope="col"><?= esc($labels[$action]) ?></th>
                                                <?php endforeach ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $row): ?>
                                                <tr>
                                                    <td><strong><?= esc($row['name']) ?></strong></td>
                                                    <?php foreach ($actions as $action): $permission = $row['actions'][$action] ?? null; ?>
                                                    <td>
                                                        <?php if ($permission): ?>
                                                            <select
                                                                class="form-select form-select-sm"
                                                                data-permission="<?= (int) $permission['id'] ?>"
                                                                aria-label="<?= esc($row['name'] . ' — ' . $labels[$action], 'attr') ?>"
                                                            >
                                                                <?php foreach (['inherit' => 'inherit', '1' => 'allow', '0' => 'deny'] as $value => $label): ?>
                                                                    <option
                                                                        value="<?= $value ?>"<?= (string) $value === $permission['override'] ? ' selected' : '' ?>
                                                                    >
                                                                        <?= esc($labels[$label]) ?>
                                                                    </option>
                                                                <?php endforeach ?>
                                                            </select>
                                                            <small
                                                                class="d-block mt-1 text-nowrap"
                                                                data-effective="<?= (int) $permission['id'] ?>"
                                                            ></small>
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
                        <?php if (!$modules): ?>
                            <section class="card ah-card">
                                <div class="card-body ah-muted"><?= esc($labels['no_permissions']) ?></div>
                            </section>
                        <?php endif ?>
                    </fieldset>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ah-stack">
            <section class="card ah-card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="ah-avatar ah-avatar-blue" aria-hidden="true"><?= esc($initials) ?></span>
                        <div class="flex-grow-1" style="min-width: 0">
                            <strong class="d-block text-break" data-summary="name"><?= esc($user['name']) ?></strong><small class="ah-muted text-break" data-summary="email"><?= esc($user['email']) ?></small>
                        </div>
                        <span class="badge rounded-pill ah-tag" data-summary="status"></span>
                    </div>
                    <dl class="mb-3">
                        <?php foreach (['allowed' => '', 'overrides' => (string) $stats['overrides'], 'last_login_at' => $date($user['last_login_at']), 'two_factor' => $labels[$user['two_factor_enabled'] ? 'enabled' : 'disabled'], 'verified_at' => $date($user['email_verified_at']), 'created_at' => $date($user['created_at'])] as $key => $value): ?>
                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                <dt class="fw-normal ah-muted"><?= esc($labels[$key]) ?></dt>
                                <dd class="mb-0 text-end" data-stat="<?= $key ?>"><?= esc($value) ?></dd>
                            </div>
                        <?php endforeach ?>
                    </dl>
                    <?php if ($canEdit): ?>
                        <button type="button" class="btn btn-primary w-100" data-user-save>
                            <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc($labels['save']) ?>
                        </button>
                    <?php endif ?>
                    <a class="btn btn-outline-secondary w-100 mt-2" href="<?= $listUrl ?>" data-user-back><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= esc($labels['back']) ?></a>
                </div>
            </section>
            <?php if ($canEdit && $access['profile'] && !$user['last_login_at']): ?>
                <section class="card ah-card">
                    <div class="card-header ah-card-heading">
                        <div>
                            <h2><?= esc($labels['first_access']) ?></h2>
                            <p class="small ah-muted mb-0"><?= esc($labels['first_access_help']) ?></p>
                        </div>
                    </div>
                    <div class="card-body">
                        <button type="button" class="btn btn-outline-primary w-100" data-user-invite>
                            <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><i class="bi bi-envelope me-1" aria-hidden="true"></i><?= esc($labels['invite']) ?>
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline-secondary w-100 mt-2"
                            data-bs-toggle="modal"
                            data-bs-target="#user-password-modal"
                        >
                            <i class="bi bi-key me-1" aria-hidden="true"></i><?= esc($labels['set_password']) ?>
                        </button>
                    </div>
                </section>
            <?php endif ?>
        </div>
    </div>
</div>
<?php if ($canEdit && $access['profile'] && !$user['last_login_at']): ?>
    <div
        class="modal fade"
        id="user-password-modal"
        tabindex="-1"
        aria-labelledby="user-password-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="user-password-title"><?= esc($labels['set_password']) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc($labels['cancel'], 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body">
                    <label class="ah-field">
                        <span><?= esc($labels['password']) ?></span>
                        <input
                            type="password"
                            class="form-control"
                            name="password"
                            maxlength="72"
                            autocomplete="new-password"
                            aria-required="true"
                        >
                    </label>
                    <small class="ah-muted"><?= esc($labels['password_help']) ?></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc($labels['cancel']) ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><?= esc($labels['save_password']) ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
<?= view('layouts/partials/discard_modal', ['leaveUrl' => $listUrl], ['saveData' => false]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/users/edit.js') ?>?v=3"></script>
<?= $this->endSection() ?>
