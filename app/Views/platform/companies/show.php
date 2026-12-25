<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php
$id = (int) $company['id'];
$url = site_url('admin/companies/' . $id);
$values = array_merge($company, session('form') ?: []);
$active = (bool) $company['status'];
?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0 text-break"><?= esc($company['name']) ?></h1>
    <nav class="ah-page-section ms-auto" aria-label="Breadcrumb">
        <ol>
            <li><a href="<?= site_url('admin') ?>"><?= esc(lang('Platform.companies')) ?></a></li>
            <li aria-current="page"><?= esc($company['name']) ?></li>
        </ol>
    </nav>
</div>
<div class="row g-3 align-items-start">
    <div class="col-lg-8">
        <div class="ah-stack">
            <form class="ah-stack" id="company-form" method="post" action="<?= $url ?>/update" novalidate>
                <?= csrf_field() ?>
                <?= view('settings/company/partials/fields', ['values' => $values, 'identity' => true], ['saveData' => false]) ?>
                <section class="card ah-card">
                    <div class="card-header ah-card-heading">
                        <div>
                            <h2><?= esc(lang('Platform.plan')) ?></h2>
                            <p class="small ah-muted mb-0">
                                <?= esc(lang('Plan.end_help', [config(\Config\Plans::class)->graceDays])) ?>
                            </p>
                        </div>
                        <?= view('platform/partials/plan_state', ['company' => $company], ['saveData' => false]) ?>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="ah-field">
                                    <span><?= esc(lang('Platform.plan')) ?></span>
                                    <select class="form-select" name="plan_id">
                                        <?php if (!$company['plan_id']): ?>
                                            <option value=""></option>
                                        <?php endif ?>
                                        <?php foreach ($plans as $plan): ?>
                                            <option
                                                value="<?= (int) $plan['id'] ?>"<?= (int) $values['plan_id'] === (int) $plan['id'] ? ' selected' : '' ?>
                                            >
                                                <?= esc($plan['name']) ?>
                                            </option>
                                        <?php endforeach ?>
                                    </select>
                                </label>
                            </div>
                            <?php foreach (['plan_start' => 'plan_start_date', 'plan_end' => 'plan_end_date'] as $label => $field): ?>
                                <div class="col-md-4">
                                    <label class="ah-field">
                                        <span><?= esc(lang('Platform.' . $label)) ?></span>
                                        <input
                                            type="date"
                                            class="form-control"
                                            name="<?= $field ?>"
                                            value="<?= esc($values[$field] ?? '', 'attr') ?>"
                                        >
                                    </label>
                                </div>
                            <?php endforeach ?>
                        </div>
                    </div>
                </section>
            </form>
            <?= view('platform/partials/domains', ['domains' => $domains, 'url' => $url], ['saveData' => false]) ?>
            <?= view('platform/partials/people', ['people' => $people, 'url' => $url], ['saveData' => false]) ?>
        </div>
    </div>
    <div class="col-lg-4">
        <section class="card ah-card">
            <div class="card-body">
                <dl class="mb-3">
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <dt class="fw-normal ah-muted"><?= esc(lang('Platform.status')) ?></dt>
                        <dd class="mb-0">
                            <span class="badge rounded-pill ah-tag ah-tag-<?= $active ? 'success' : 'danger' ?>"><?= esc(lang('Platform.' . ($active ? 'active' : 'inactive'))) ?></span>
                        </dd>
                    </div>
                    <?php foreach (['users' => $company['users_count'] . ((int) $company['max_users'] > 0 ? ' / ' . $company['max_users'] : ''), 'created_at' => platform_date($company['created_at']), 'identifier' => $company['slug']] as $label => $value): ?>
                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                            <dt class="fw-normal ah-muted"><?= esc(lang('Platform.' . $label)) ?></dt>
                            <dd class="mb-0 text-end text-break"><?= esc($value) ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>
                <button class="btn btn-primary w-100" form="company-form">
                    <i class="bi bi-check2" aria-hidden="true"></i> <?= esc(lang('Platform.save')) ?>
                </button>
                <a class="btn btn-outline-secondary w-100 mt-2" href="<?= $url ?>/billing">
                    <i class="bi bi-receipt" aria-hidden="true"></i> <?= esc(lang('Billing.invoices')) ?>
                </a>
                <button
                    type="button"
                    class="btn btn-outline-secondary w-100 mt-2"
                    data-bs-toggle="modal"
                    data-bs-target="#support-modal"<?= $active ? '' : ' disabled' ?>
                >
                    <i class="bi bi-headset" aria-hidden="true"></i> <?= esc(lang('Support.enter')) ?>
                </button>
                <button
                    type="button"
                    class="btn btn-outline-<?= $active ? 'danger' : 'success' ?> w-100 mt-2"
                    data-bs-toggle="modal"
                    data-bs-target="#company-status-modal"
                >
                    <?= esc(lang('Platform.' . ($active ? 'deactivate' : 'activate'))) ?>
                </button>
                <a class="btn btn-outline-secondary w-100 mt-2" href="<?= site_url('admin') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= esc(lang('Platform.back')) ?></a>
            </div>
        </section>
        <section class="card ah-card mt-3">
            <div class="card-header ah-card-heading">
                <div>
                    <h2><?= esc(lang('Platform.data')) ?></h2>
                    <p class="small ah-muted mb-0"><?= esc(lang('Platform.export_help')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <form method="post" action="<?= $url ?>/export" data-download>
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-secondary w-100">
                        <i class="bi bi-download" aria-hidden="true"></i> <?= esc(lang('Platform.export')) ?>
                    </button>
                </form>
                <button
                    type="button"
                    class="btn btn-outline-danger w-100 mt-2"
                    data-bs-toggle="modal"
                    data-bs-target="#company-delete-modal"<?= $active ? ' disabled' : '' ?>
                >
                    <i class="bi bi-trash" aria-hidden="true"></i> <?= esc(lang('Platform.delete')) ?>
                </button>
                <?php if ($active): ?>
                    <p class="small ah-muted mb-0 mt-2"><?= esc(lang('Platform.delete_active')) ?></p>
                <?php endif ?>
            </div>
        </section>
    </div>
</div>
<div
    class="modal fade"
    id="company-status-modal"
    tabindex="-1"
    aria-labelledby="company-status-title"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= $url ?>/status">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= $active ? 0 : 1 ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="company-status-title">
                    <?= esc(lang('Platform.' . ($active ? 'deactivate' : 'activate'))) ?>
                </h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold text-break mb-1"><?= esc($company['name']) ?></p>
                <p class="mb-0"><?= esc(lang('Platform.' . ($active ? 'deactivate_help' : 'activate_help'))) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <?= esc(lang('Platform.cancel')) ?>
                </button>
                <button class="btn btn-<?= $active ? 'danger' : 'success' ?>">
                    <?= esc(lang('Platform.' . ($active ? 'deactivate' : 'activate'))) ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?php if (!$active): ?>
    <div
        class="modal fade"
        id="company-delete-modal"
        tabindex="-1"
        aria-labelledby="company-delete-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= $url ?>/delete" autocomplete="off" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="company-delete-title"><?= esc(lang('Platform.delete')) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body ah-stack">
                    <p class="mb-0"><?= esc(lang('Platform.delete_help')) ?></p>
                    <label class="ah-field">
                        <span><?= esc(lang('Platform.delete_confirm', [$company['name']])) ?></span>
                        <input class="form-control" name="confirm_name" aria-required="true">
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Platform.cancel')) ?>
                    </button>
                    <button class="btn btn-danger"><?= esc(lang('Platform.delete')) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
<?= view('platform/partials/support_modal', ['company' => $company, 'url' => $url], ['saveData' => false]) ?>
<?= view('platform/partials/domain_modals', ['domains' => $domains, 'url' => $url], ['saveData' => false]) ?>
<?= view('platform/partials/owner_modals', ['groups' => $groups, 'url' => $url], ['saveData' => false]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/company-people.js') ?>?v=1"></script>
<?= $this->endSection() ?>
