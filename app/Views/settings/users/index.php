<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => $labels['users_title']], ['saveData' => false]) ?>
<script type="application/json" id="user-page-config"><?= $config ?></script>
<section class="card ah-card ah-data-panel ah-data-showcase w-100" id="company-users">
    <header class="card-header ah-card-heading py-2 px-3 align-items-center">
        <div>
            <h2 class="h5 mb-1"><?= esc($labels['users_list']) ?></h2>
            <p class="small mb-0 ah-muted"><?= esc($labels['users_description']) ?></p>
        </div>
        <div class="ah-actions gap-2 align-items-center">
            <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                data-directory-refresh
                aria-label="<?= esc($labels['refresh'], 'attr') ?>"
            >
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-directory-export>
                <i class="bi bi-download" aria-hidden="true"></i> <?= esc($labels['export']) ?>
            </button>
            <?php if (auth_can('settings.users.create')): ?>
                <button
                    type="button"
                    class="btn btn-sm btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#user-create-modal"
                >
                    <i class="bi bi-person-plus" aria-hidden="true"></i> <?= esc($labels['new_user']) ?>
                </button>
            <?php endif ?>
        </div>
    </header>
    <div class="card-body p-2">
        <div class="alert alert-danger" data-directory-error role="alert" hidden></div>
        <div class="dt-container w-100">
            <div class="row align-items-center gx-2 gy-0 mx-0 mt-0">
                <div class="col-12 col-md-6">
                    <div class="dt-search">
                        <label for="directory-search"><?= esc($labels['search']) ?></label>
                        <input
                            id="directory-search"
                            type="search"
                            class="form-control form-control-sm py-1 px-2 w-auto"
                            data-directory-search
                            placeholder="<?= esc($labels['search'], 'attr') ?>"
                        >
                    </div>
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-directory-clear>
                        <i class="bi bi-eraser" aria-hidden="true"></i> <?= esc($labels['clear_filters']) ?>
                    </button>
                </div>
            </div>
            <div class="table-responsive overflow-y-hidden w-100">
                <table class="table table-sm table-hover align-middle ah-table ah-interactive-table w-100 mb-0">
                    <caption class="visually-hidden"><?= esc($labels['users_title']) ?></caption>
                    <thead>
                        <tr>
                            <?php foreach (['name'=>'name','phone'=>'phone','group'=>'group','status'=>'status','two_factor'=>'two_factor','verified'=>'verified','created_at'=>'created_at','last_login_at'=>'last_login_at'] as $field=>$label): ?>
                                <th
                                    scope="col"
                                    data-sort-column="<?= esc($field, 'attr') ?>"
                                    aria-sort="<?= $field === 'name' ? 'ascending' : 'none' ?>"
                                >
                                    <button
                                        type="button"
                                        class="btn btn-sm p-0 border-0 rounded-0 text-start w-100 d-flex align-items-center justify-content-between gap-2"
                                        data-directory-sort="<?= esc($field, 'attr') ?>"
                                    >
                                        <?php if ($field === 'two_factor'): ?>
                                            <?= esc($labels['two_factor_short']) ?>
                                        <?php else: ?>
                                            <?= esc($labels[$label]) ?>
                                        <?php endif ?>
                                        <i
                                            class="bi <?= $field === 'name' ? 'bi-sort-alpha-down' : 'bi-arrow-down-up' ?> opacity-50"
                                            aria-hidden="true"
                                        ></i>
                                    </button>
                                </th>
                            <?php endforeach ?>
                            <th scope="col" class="text-end"><?= esc($labels['actions']) ?></th>
                        </tr>
                        <tr class="ah-column-filters">
                            <?php foreach (['name','phone'] as $field): ?>
                                <td>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm py-1 px-2"
                                        data-directory-<?= esc($field, 'attr') ?>
                                        placeholder="<?= esc($labels['filter'], 'attr') ?>"
                                        aria-label="<?= esc($labels[$field], 'attr') ?>"
                                    >
                                </td>
                            <?php endforeach ?>
                            <td>
                                <select
                                    class="form-select form-select-sm py-1 ps-2"
                                    data-directory-group
                                    aria-label="<?= esc($labels['group'], 'attr') ?>"
                                >
                                    <option value=""><?= esc($labels['all']) ?></option>
                                </select>
                            </td>
                            <td>
                                <select
                                    class="form-select form-select-sm py-1 ps-2"
                                    data-directory-status
                                    aria-label="<?= esc($labels['status'], 'attr') ?>"
                                >
                                    <option value=""><?= esc($labels['all']) ?></option>
                                    <option value="active"><?= esc($labels['active']) ?></option>
                                    <option value="inactive"><?= esc($labels['inactive']) ?></option>
                                    <option value="blocked"><?= esc($labels['blocked_users']) ?></option>
                                </select>
                            </td>
                            <td>
                                <select
                                    class="form-select form-select-sm py-1 ps-2"
                                    data-directory-factor
                                    aria-label="<?= esc($labels['two_factor'], 'attr') ?>"
                                >
                                    <option value=""><?= esc($labels['all']) ?></option>
                                    <option value="1"><?= esc($labels['enabled']) ?></option>
                                    <option value="0"><?= esc($labels['disabled']) ?></option>
                                </select>
                            </td>
                            <td>
                                <select
                                    class="form-select form-select-sm py-1 ps-2"
                                    data-directory-verified
                                    aria-label="<?= esc($labels['verified'], 'attr') ?>"
                                >
                                    <option value=""><?= esc($labels['all']) ?></option>
                                    <option value="1"><?= esc($labels['verified']) ?></option>
                                    <option value="0"><?= esc($labels['unverified']) ?></option>
                                </select>
                            </td>
                            <?php foreach (['created_at','last_login_at'] as $field): ?>
                                <td>
                                    <input
                                        type="date"
                                        class="form-control form-control-sm py-1 px-2"
                                        data-directory-<?= esc($field, 'attr') ?>
                                        aria-label="<?= esc($labels[$field], 'attr') ?>"
                                    >
                                </td>
                            <?php endforeach ?>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody data-directory-list aria-live="polite"></tbody>
                </table>
            </div>
            <div class="row align-items-center gx-2 gy-0 mx-0 mb-0" data-directory-pager>
                <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center gap-3">
                    <p class="mb-0 dt-info" data-directory-count aria-live="polite"></p>
                    <label class="dt-length">
                        <?= esc($labels['show']) ?>
                        <select class="form-select form-select-sm py-1 ps-2 w-auto" data-directory-size>
                            <option>10</option>
                            <option>25</option>
                            <option>50</option>
                            <option>100</option>
                        </select>
                        <?= esc($labels['entries']) ?>
                    </label>
                </div>
                <nav
                    class="col-12 col-lg-5 d-flex align-items-center justify-content-lg-end gap-2"
                    aria-label="<?= esc($labels['results'], 'attr') ?>"
                >
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-directory-prev>
                        <?= esc($labels['previous']) ?>
                    </button>
                    <span class="small" data-directory-page></span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-directory-next>
                        <?= esc($labels['next']) ?>
                    </button>
                </nav>
            </div>
        </div>
    </div>
</section>
<?php if (auth_can('settings.users.create')): ?>
    <div class="modal fade" id="user-create-modal" tabindex="-1" aria-labelledby="user-create-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="user-create-title"><?= esc($labels['new_user']) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc($labels['cancel'], 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <label class="ah-field">
                        <span><?= esc($labels['name']) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                        <input type="text" class="form-control" name="name" maxlength="150" autocomplete="off" aria-required="true">
                    </label>
                    <label class="ah-field">
                        <span><?= esc($labels['email']) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                        <input
                            type="email"
                            class="form-control"
                            name="email"
                            maxlength="150"
                            autocomplete="off"
                            aria-required="true"
                        >
                    </label>
                    <p class="small ah-muted mb-0"><?= esc($labels['create_help']) ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc($labels['cancel']) ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span><?= esc($labels['create_continue']) ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script type="module" src="<?= base_url('assets/base/js/users/index.js') ?>?v=4"></script>
<script src="<?= base_url('assets/base/js/users/create.js') ?>?v=2"></script>
<?= $this->endSection() ?>
