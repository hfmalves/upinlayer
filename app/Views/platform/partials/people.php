<?php
/**
 * Everyone in the company. Only the owners can be changed here.
 * @var array $people
 * @var string $url
 */
$labels = lang('Admin/UserAdmin.ui');
$size = 5;
$hasOwner = in_array(true, array_column($people, 'owner'), true);
?>
<section class="card ah-card ah-data-panel" id="company-people" data-people-size="<?= $size ?>">
    <div class="card-header ah-card-heading align-items-center">
        <div>
            <h2><?= esc(lang('Platform.users')) ?></h2>
            <p class="small ah-muted mb-0"><?= esc(lang('Platform.people_help')) ?></p>
        </div>
        <button
            type="button"
            class="btn btn-sm btn-primary text-nowrap"
            data-bs-toggle="modal"
            data-bs-target="#owner-add-modal"
        >
            <i class="bi bi-person-plus" aria-hidden="true"></i> <?= esc(lang('Platform.owner_add')) ?>
        </button>
    </div>
    <div class="card-body p-2">
        <?php if (!$hasOwner): ?>
            <div class="alert alert-warning mb-2"><?= esc(lang('Platform.no_owner')) ?></div>
        <?php endif ?>
        <input
            type="search"
            class="form-control form-control-sm mb-2"
            data-people-search
            placeholder="<?= esc($labels['search'], 'attr') ?>"
            aria-label="<?= esc($labels['search'], 'attr') ?>"
        >
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle ah-table w-100 mb-0">
                <thead>
                    <tr>
                        <?php foreach (['name', 'phone', 'group', 'status', 'last_login_at'] as $label): ?>
                            <th scope="col"><?= esc($labels[$label]) ?></th>
                        <?php endforeach ?>
                        <th scope="col" class="text-end"><?= esc($labels['actions']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($people as $position => $person): ?>
                        <?php
                        $state = $person['blocked'] ? 'blocked_users' : ($person['active'] ? 'active' : 'inactive');
                        $color = ['active' => 'success', 'inactive' => 'danger', 'blocked_users' => 'warning'][$state];
                        $data = json_encode(array_intersect_key($person, array_flip(['id', 'name', 'email', 'phone'])) + ['status' => (int) $person['active']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                        $actions = $person['owner'] ? ['edit' => 'pencil-square', 'remove' => 'person-dash'] : ['promote' => 'person-up'];
                        ?>
                        <tr data-person<?= $position >= $size ? ' hidden' : '' ?>>
                            <td class="py-2">
                                <strong class="text-break"><?= esc($person['name']) ?></strong><small class="d-block ah-muted text-break"><?= esc($person['email']) ?></small>
                            </td>
                            <td class="text-nowrap py-2"><?= esc($person['phone'] ?: '—') ?></td>
                            <td class="py-2">
                                <?php if ($person['owner']): ?>
                                    <i class="bi bi-star-fill text-warning" aria-hidden="true"></i>
                                <?php endif ?>
                                <?= esc($person['group'] ?: $labels['no_group']) ?>
                            </td>
                            <td class="py-2">
                                <span class="badge rounded-pill ah-tag ah-tag-<?= $color ?> w-100 text-center justify-content-center"><?= esc($labels[$state]) ?></span>
                            </td>
                            <td class="text-nowrap py-2">
                                <?= esc($person['last_login_at'] ? platform_date($person['last_login_at'], true) : lang('Platform.never_signed_in')) ?>
                            </td>
                            <td class="py-2">
                                <div class="d-flex justify-content-end gap-1">
                                    <?php if ($person['owner'] && $person['active'] && !$person['last_login_at']): ?>
                                        <form method="post" action="<?= $url ?>/owners/<?= $person['id'] ?>/invite">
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
                                    <?php foreach ($actions as $action => $icon): $name = esc(lang('Platform.owner_' . $action), 'attr'); ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-<?= $action === 'remove' ? 'danger' : 'secondary' ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#owner-<?= $action ?>-modal"
                                        data-person-values="<?= esc($data) ?>"
                                        title="<?= $name ?>"
                                        aria-label="<?= $name ?>"
                                    >
                                        <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i>
                                    </button>
                                    <?php endforeach ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <tr data-people-empty<?= $people ? ' hidden' : '' ?>>
                        <td colspan="6" class="text-center py-3 ah-muted">
                            <?= esc($people ? $labels['no_results'] : $labels['no_users']) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 mt-2 px-1">
            <span class="small ah-muted"><?= esc($labels['results']) ?>: <span data-people-count><?= count($people) ?></span></span>
            <nav class="d-flex align-items-center gap-2" aria-label="<?= esc(lang('Platform.users'), 'attr') ?>">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-people-move="-1" disabled>
                    <?= esc($labels['previous']) ?>
                </button>
                <span class="small" data-people-page>1 / <?= max(1, (int) ceil(count($people) / $size)) ?></span>
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-people-move="1"<?= count($people) > $size ? '' : ' disabled' ?>
                >
                    <?= esc($labels['next']) ?>
                </button>
            </nav>
        </div>
    </div>
</section>
