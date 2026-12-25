<?php
/**
 * One modal for each action. company-people.js fills in the chosen person and the address.
 * @var string $url
 * @var array $groups Access that a removed owner can keep
 */
$fields = ['name' => ['text', 150, true], 'email' => ['email', 150, true], 'phone' => ['tel', 50, false]];
$modals = [
    'add' => ['/owners', 'primary', ['name', 'email']],
    'edit' => ['/owners/{id}', 'primary', ['name', 'email', 'phone']],
    'promote' => ['/owners/{id}/promote', 'primary', []],
    'remove' => ['/owners/{id}/remove', 'danger', []],
];
?>
<?php foreach ($modals as $action => [$path, $color, $names]): ?>
    <div
        class="modal fade"
        id="owner-<?= $action ?>-modal"
        data-clear-on-close
        tabindex="-1"
        aria-labelledby="owner-<?= $action ?>-title"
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
                    <h2 class="modal-title fs-5" id="owner-<?= $action ?>-title"><?= esc(lang('Platform.owner_' . $action)) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <?php if ($names === []): ?>
                        <p class="fw-semibold text-break mb-0" data-person-name></p>
                    <?php endif ?>
                    <?php foreach ($names as $name): [$type, $max, $needed] = $fields[$name]; ?>
                    <label class="ah-field">
                        <span><?= esc(lang('Platform.' . $name)) ?><?= $needed ? ' <span class="text-danger" aria-hidden="true">*</span>' : '' ?></span>
                        <input
                            type="<?= $type ?>"
                            class="form-control"
                            name="<?= $name ?>"
                            maxlength="<?= $max ?>"<?= $needed ? ' aria-required="true"' : '' ?>
                        >
                    </label>
                    <?php endforeach ?>
                    <?php if ($action === 'edit'): ?>
                        <label class="ah-field">
                            <span><?= esc(lang('Platform.status')) ?></span>
                            <select class="form-select" name="status">
                                <option value="1"><?= esc(lang('Admin/UserAdmin.ui.active')) ?></option>
                                <option value="0"><?= esc(lang('Admin/UserAdmin.ui.inactive')) ?></option>
                            </select>
                        </label>
                    <?php elseif ($action === 'remove'): ?>
                        <label class="ah-field">
                            <span><?= esc(lang('Platform.access_after')) ?></span>
                            <select class="form-select" name="group_id">
                                <option value="0"><?= esc(lang('Platform.no_access')) ?></option>
                                <?php foreach ($groups as $group): ?>
                                    <option value="<?= (int) $group['id'] ?>"><?= esc($group['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </label>
                    <?php endif ?>
                    <p class="small ah-muted mb-0"><?= esc(lang('Platform.owner_' . $action . '_help')) ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Platform.cancel')) ?>
                    </button>
                    <button class="btn btn-<?= $color ?>">
                        <?= esc(lang($action === 'edit' ? 'Platform.save' : 'Platform.owner_' . $action)) ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach ?>
