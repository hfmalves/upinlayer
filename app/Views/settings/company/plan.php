<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => lang('Admin/SettingsNavigation.plan_title')], ['saveData' => false]) ?>
<div class="ah-stack w-100" id="company-billing">
    <div class="ah-billing-grid">
        <section class="card ah-card">
            <div class="card-header ah-card-heading">
                <div>
                    <h2><?= esc(lang('Billing.current_subscription')) ?></h2>
                </div>
                <span class="badge rounded-pill ah-tag ah-tag-primary"><?= esc(lang('Billing.current_plan')) ?></span>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                    <div>
                        <h2 class="h2 mb-1"><?= esc($plan['name'] ?? lang('Admin/SettingsNavigation.no_plan')) ?></h2>
                        <?php if (!empty($plan['description'])): ?>
                            <p class="small ah-muted mb-0"><?= esc($plan['description']) ?></p>
                        <?php endif ?>
                    </div>
                    <?php if ($plan): ?>
                        <div class="text-end">
                            <strong class="fs-4"><?= esc(number_format((float) ($plan['price_monthly'] ?? 0), 2, service('request')->getLocale() === 'en' ? '.' : ',', service('request')->getLocale() === 'en' ? ',' : '.')) ?> <?= esc($plan['currency'] ?? 'EUR') ?></strong><small class="d-block ah-muted"><?= esc(lang('Billing.per_month')) ?></small>
                        </div>
                    <?php endif ?>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="rounded-3 bg-body-tertiary p-3 h-100">
                            <i class="bi bi-people text-primary" aria-hidden="true"></i><strong class="d-block fs-5 mt-1"><?= esc($plan ? ((int) ($plan['max_users'] ?? 0) > 0 ? $plan['max_users'] : lang('Billing.unlimited')) : '—') ?></strong><small class="ah-muted"><?= esc(lang('Admin/SettingsNavigation.limit_users')) ?></small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 bg-body-tertiary p-3 h-100">
                            <i class="bi bi-hdd text-primary" aria-hidden="true"></i><strong class="d-block fs-5 mt-1"><?= esc($plan['max_storage_mb'] ?? '—') ?> <small>MB</small></strong><small class="ah-muted"><?= esc(lang('Admin/SettingsNavigation.limit_storage')) ?></small>
                        </div>
                    </div>
                </div>
                <?php $features = array_filter(['has_api_access'=>'api','has_automation'=>'automation','has_priority_support'=>'priority_support','has_custom_domain'=>'custom_domain'], static fn($key) => !empty($plan[$key]), ARRAY_FILTER_USE_KEY); ?>
                <?php if ($features): ?>
                    <div class="d-flex flex-wrap gap-2 small mb-3">
                        <?php foreach ($features as $label): ?>
                            <span class="badge rounded-pill ah-tag ah-tag-success"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('Billing.'.$label)) ?></span>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
                <div class="d-flex gap-2 w-100 mt-auto">
                    <button
                        type="button"
                        class="btn btn-primary flex-grow-1"
                        style="flex-basis: 90%; min-width: 0"
                        data-bs-toggle="modal"
                        data-bs-target="#change-membership"<?= !auth_can('settings.company.update') ? ' disabled' : '' ?>
                    >
                        <i class="bi bi-arrow-up-circle me-1" aria-hidden="true"></i><?= esc(lang('Billing.change_plan')) ?>
                    </button>
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        style="flex-basis: 10%; min-width: 0"
                        disabled
                        title="<?= esc(lang('Billing.cancel_renewal'), 'attr') ?>"
                        aria-label="<?= esc(lang('Billing.cancel_renewal'), 'attr') ?>"
                    >
                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                    </button>
                </div>
                <?php if (!$upgradePlans): ?>
                    <p class="small ah-muted mb-0 mt-2"><?= esc(lang('Billing.no_upgrades')) ?></p>
                <?php endif ?>
            </div>
        </section>
        <section class="card ah-card" id="plan-usage">
            <div class="card-header ah-card-heading">
                <div>
                    <h2><?= esc(lang('Billing.current_usage')) ?></h2>
                </div>
            </div>
            <div class="card-body">
                <?php
                $decimal = service('request')->getLocale() === 'en' ? '.' : ',';
                $usageSize = static fn(int $bytes): string => $bytes >= 1048576 || $bytes === 0
                    ? preg_replace('~[.,]0$~', '', number_format($bytes / 1048576, 1, $decimal, '')) . ' MB'
                    : max(1, (int) round($bytes / 1024)) . ' KB';
                $usageItems = ['users' => [lang('Admin/SettingsNavigation.limit_users'), 'strval'], 'storage' => [lang('Admin/SettingsNavigation.limit_storage'), $usageSize]];
                ?>
                <div class="row g-3">
                    <?php foreach ($usageItems as $key => [$label, $format]): $metric = $usage[$key];
                    $percent = $metric['percent'];
                    $display = $percent === null ? '' : ($percent > 0 && $percent < 1 ? '<1%' : round($percent) . '%');
                    $summary = lang('Billing.usage_of', [$format($metric['used']), $metric['limit'] > 0 ? $format($metric['limit']) : lang('Billing.unlimited')]); ?>
                    <div class="col-sm-6 text-center">
                        <?php if ($percent !== null): ?>
                            <div
                                role="img"
                                aria-label="<?= esc($label . ': ' . $display, 'attr') ?>"
                                style="min-height: 210px"
                                data-usage-chart
                                data-percent="<?= esc($percent, 'attr') ?>"
                                data-display="<?= esc($display, 'attr') ?>"
                                data-label="<?= esc($label, 'attr') ?>"
                                data-state="<?= esc($metric['state'], 'attr') ?>"
                            ></div>
                        <?php else: ?>
                            <p class="small ah-muted mb-1"><?= esc($label) ?></p>
                        <?php endif ?>
                        <strong class="d-block"><?= esc($summary) ?></strong>
                        <?php if ($metric['state'] !== 'ok'): ?>
                            <span
                                class="badge rounded-pill ah-tag ah-tag-<?= $metric['state'] === 'reached' ? 'danger' : 'warning' ?> mt-2"
                            ><?= esc(lang('Billing.limit_' . $metric['state'])) ?></span>
                        <?php endif ?>
                    </div>
                    <?php endforeach ?>
                </div>
            </div>
        </section>
    </div>
    <?= view('settings/company/partials/billing_table', ['entries' => $billingHistory, 'documentsUrl' => site_url('settings/company/billing')], ['saveData' => false]) ?>
</div>

<?php if (auth_can('settings.company.update')): ?>
    <div
        aria-hidden="true"
        aria-labelledby="change-membership-title"
        class="modal fade"
        id="change-membership"
        tabindex="-1"
    >
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="change-membership-title">
                        <?= esc(lang('Billing.choose_plan')) ?>
                    </h2>
                    <button
                        aria-label="<?= esc(lang('Shell.close'), 'attr') ?>"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        type="button"
                    >
                    </button>
                </div>
                <div class="modal-body">
                    <form
                        class="ah-stack"
                        data-plan-form
                        id="plan-upgrade-form"
                        action="<?= site_url('settings/company/plan/upgrade') ?>"
                        method="post"
                        data-csrf-header="<?= esc(csrf_header(), 'attr') ?>"
                        data-csrf-token="<?= esc(csrf_hash(), 'attr') ?>"
                        data-error-message="<?= esc(lang('Billing.upgrade_error'), 'attr') ?>"
                    >
                        <p class="small ah-muted mb-0"><?= esc(lang('Billing.upgrade_help')) ?></p>
                        <div class="alert alert-danger" data-upgrade-error role="alert" hidden></div>
                        <label class="ah-field">
                            <span><?= esc(lang('Billing.plan')) ?></span>
                            <select class="form-select" name="plan_id">
                                <?php if ($plan): ?>
                                    <?php $currentQuote = number_format((float) ($plan['price_monthly'] ?? 0), 2, service('request')->getLocale() === 'en' ? '.' : ',', service('request')->getLocale() === 'en' ? ',' : '.').' '.($plan['currency'] ?? 'EUR').' '.lang('Billing.per_month').' · '.((int) ($plan['max_users'] ?? 0) > 0 ? $plan['max_users'] : lang('Billing.unlimited')).' '.lang('Admin/SettingsNavigation.limit_users').' · '.($plan['max_storage_mb'] ?? 0).' MB'; ?>
                                    <option
                                        value="<?= (int) $plan['id'] ?>"
                                        data-current-plan
                                        data-quote="<?= esc($currentQuote, 'attr') ?>"
                                        selected
                                    >
                                        <?= esc($plan['name']) ?> — <?= esc(lang('Billing.current_plan')) ?>
                                    </option>
                                <?php else: ?>
                                    <option value=""><?= esc(lang('Billing.choose_plan')) ?></option>
                                <?php endif ?>
                                <?php foreach ($upgradePlans as $upgrade): ?>
                                    <?php $quote = number_format((float) $upgrade['price_monthly'], 2, service('request')->getLocale() === 'en' ? '.' : ',', service('request')->getLocale() === 'en' ? ',' : '.').' '.$upgrade['currency'].' '.lang('Billing.per_month').' · '.((int) $upgrade['max_users'] > 0 ? $upgrade['max_users'] : lang('Billing.unlimited')).' '.lang('Admin/SettingsNavigation.limit_users').' · '.$upgrade['max_storage_mb'].' MB'; ?>
                                    <option value="<?= (int) $upgrade['id'] ?>" data-quote="<?= esc($quote, 'attr') ?>">
                                        <?= esc($upgrade['name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </label>
                        <label class="ah-field">
                            <span><?= esc(lang('Billing.billing_interval')) ?></span>
                            <select class="form-select" name="interval" disabled>
                                <option value="monthly"><?= esc(lang('Billing.monthly')) ?></option>
                            </select>
                        </label>
                        <p data-plan-quote aria-live="polite"></p>
                        <div class="ah-actions">
                            <button class="btn btn-primary" type="submit" data-upgrade-submit disabled>
                                <?= esc(lang('Billing.confirm_upgrade')) ?>
                            </button>
                            <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">
                                <?= esc(lang('Billing.cancel')) ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/apexcharts/dist/apexcharts.min.js') ?>"></script>
<script src="<?= base_url('assets/base/js/plan-usage.js') ?>?v=1"></script>
<script src="<?= base_url('assets/base/js/billing-history.js') ?>?v=3"></script>
<script src="<?= base_url('assets/base/js/plan-upgrade.js') ?>?v=3"></script>
<?= $this->endSection() ?>
