<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php
$form = session('form') ?? [];
$total = $pager->getTotal();
?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<section class="card ah-card ah-data-panel ah-data-showcase w-100">
    <header class="card-header ah-card-heading py-2 px-3 align-items-center">
        <div>
            <h2 class="h5 mb-1"><?= esc(lang('Platform.companies_list')) ?></h2>
            <p class="small mb-0 ah-muted"><?= esc(lang('Platform.companies_help')) ?></p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#company-create-modal">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Platform.new_company')) ?>
        </button>
    </header>
    <div class="card-body p-2">
        <form method="get" action="<?= site_url('admin') ?>" class="row g-2 align-items-end mb-2">
            <div class="col-md-5">
                <input
                    type="search"
                    class="form-control"
                    name="q"
                    value="<?= esc($filters['q'], 'attr') ?>"
                    placeholder="<?= esc(lang('Platform.search'), 'attr') ?>"
                    aria-label="<?= esc(lang('Platform.search'), 'attr') ?>"
                >
            </div>
            <div class="col-md-3">
                <select class="form-select" name="plan" aria-label="<?= esc(lang('Platform.plan'), 'attr') ?>">
                    <option value=""><?= esc(lang('Platform.all_plans')) ?></option>
                    <?php foreach ($plans as $plan): ?>
                        <option
                            value="<?= (int) $plan['id'] ?>"<?= $filters['plan'] === (int) $plan['id'] ? ' selected' : '' ?>
                        >
                            <?= esc($plan['name']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status" aria-label="<?= esc(lang('Platform.status'), 'attr') ?>">
                    <option value=""><?= esc(lang('Platform.all_status')) ?></option>
                    <?php foreach (['1' => 'active', '0' => 'inactive'] as $value => $label): ?>
                        <option value="<?= $value ?>"<?= $filters['status'] === (string) $value ? ' selected' : '' ?>>
                            <?= esc(lang('Platform.' . $label)) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100">
                    <i class="bi bi-search" aria-hidden="true"></i> <?= esc(lang('Platform.filter')) ?>
                </button>
            </div>
        </form>
        <div class="table-responsive overflow-y-hidden">
            <table class="table table-sm table-hover align-middle ah-table mb-0">
                <thead>
                    <tr>
                        <?php foreach (['name', 'plan', 'users', 'plan_end', 'created_at', 'status'] as $column): ?>
                            <th scope="col"><?= esc(lang('Platform.' . $column)) ?></th>
                        <?php endforeach ?>
                        <th scope="col" class="text-end"><?= esc(lang('Platform.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($companies as $company): $url = site_url('admin/companies/' . $company['id']); ?>
                    <tr>
                        <td style="min-width: 12rem">
                            <a class="fw-semibold text-break" href="<?= $url ?>"><?= esc($company['name']) ?></a><small class="d-block ah-muted text-break"><?= esc($company['email'] ?? '') ?></small>
                        </td>
                        <td><?= esc($company['plan_name'] ?? '—') ?></td>
                        <td>
                            <?= (int) $company['users_count'] ?><?= (int) $company['max_users'] > 0 ? ' / ' . (int) $company['max_users'] : '' ?>
                        </td>
                        <td>
                            <?= esc(platform_date($company['plan_end_date'])) ?>
                            <?= view('platform/partials/plan_state', ['company' => $company], ['saveData' => false]) ?>
                        </td>
                        <td><?= esc(platform_date($company['created_at'])) ?></td>
                        <td>
                            <span
                                class="badge rounded-pill ah-tag ah-tag-<?= $company['status'] ? 'success' : 'danger' ?>"
                            ><?= esc(lang('Platform.' . ($company['status'] ? 'active' : 'inactive'))) ?></span>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-outline-secondary" href="<?= $url ?>"><i class="bi bi-pencil-square" aria-hidden="true"></i> <?= esc(lang('Platform.manage')) ?></a>
                        </td>
                    </tr>
                    <?php endforeach ?>
                    <?php if (!$companies): ?>
                        <tr>
                            <td colspan="7" class="text-center ah-muted py-4"><?= esc(lang('Platform.empty')) ?></td>
                        </tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
        <?= view('layouts/partials/pager', ['pager' => $pager], ['saveData' => false]) ?>
    </div>
</section>
<div
    class="modal fade"
    id="company-create-modal"
    tabindex="-1"
    aria-labelledby="company-create-title"
    aria-hidden="true"<?= $form ? ' data-reopen' : '' ?>
>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= site_url('admin/companies') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="company-create-title"><?= esc(lang('Platform.new_company')) ?></h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body ah-stack">
                <label class="ah-field">
                    <span><?= esc(lang('Platform.name')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                    <input
                        class="form-control"
                        name="name"
                        maxlength="150"
                        value="<?= esc($form['name'] ?? '', 'attr') ?>"
                        aria-required="true"
                    >
                </label>
                <label class="ah-field">
                    <span><?= esc(lang('Platform.plan')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                    <select class="form-select" name="plan_id" aria-required="true">
                        <?php foreach ($plans as $plan): ?>
                            <option
                                value="<?= (int) $plan['id'] ?>"<?= (int) ($form['plan_id'] ?? 0) === (int) $plan['id'] ? ' selected' : '' ?>
                            >
                                <?= esc($plan['name']) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label class="ah-field">
                    <span><?= esc(lang('Platform.owner_name')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                    <input
                        class="form-control"
                        name="owner_name"
                        maxlength="150"
                        value="<?= esc($form['owner_name'] ?? '', 'attr') ?>"
                        aria-required="true"
                    >
                </label>
                <label class="ah-field">
                    <span><?= esc(lang('Platform.owner_email')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                    <input
                        type="email"
                        class="form-control"
                        name="owner_email"
                        maxlength="150"
                        value="<?= esc($form['owner_email'] ?? '', 'attr') ?>"
                        aria-required="true"
                    >
                </label>
                <p class="small ah-muted mb-0"><?= esc(lang('Platform.create_help')) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <?= esc(lang('Platform.cancel')) ?>
                </button>
                <button class="btn btn-primary"><?= esc(lang('Platform.create')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
