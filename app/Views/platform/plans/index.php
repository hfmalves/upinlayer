<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<section class="card ah-card ah-data-panel ah-data-showcase w-100 mb-3">
    <header class="card-header ah-card-heading py-2 px-3">
        <div>
            <h2 class="h5 mb-1"><?= esc(lang('Platform.plans_list')) ?></h2>
            <p class="small mb-0 ah-muted"><?= esc(lang('Platform.plans_help')) ?></p>
        </div>
    </header>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle ah-table mb-0">
                <thead>
                    <tr>
                        <?php foreach (['name', 'price_monthly', 'price_yearly', 'users', 'storage', 'companies', 'status'] as $column): ?>
                            <th scope="col"><?= esc(lang('Platform.' . $column)) ?></th>
                        <?php endforeach ?>
                        <th scope="col" class="text-end"><?= esc(lang('Platform.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plans as $plan): ?>
                        <?php $url = site_url('admin/plans/' . $plan['id']); ?>
                        <tr>
                            <td style="min-width: 10rem">
                                <a class="fw-semibold" href="<?= $url ?>"><?= esc($plan['name']) ?></a>
                                <small class="d-block ah-muted"><?= esc($plan['description'] ?? '') ?></small>
                                <small class="d-block mt-1"><?= esc(\App\Services\Plans\PlanLimits::text($plan, $enabled[(int) $plan['id']] ?? [])) ?></small>
                            </td>
                            <td class="text-nowrap">
                                <?= esc(platform_money($plan['price_monthly'], $plan['currency'])) ?>
                            </td>
                            <td class="text-nowrap">
                                <?= esc(platform_money($plan['price_yearly'], $plan['currency'])) ?>
                            </td>
                            <?php foreach ([(int) $plan['max_users'] ?: lang('Billing.unlimited'), platform_storage((int) $plan['max_storage_mb'])] as $limit): ?>
                                <td class="text-nowrap">
                                    <?= esc((string) $limit) ?>
                                </td>
                            <?php endforeach ?>
                            <td>
                                <a href="<?= site_url('admin') . '?plan=' . (int) $plan['id'] ?>"><?= (int) ($companies[$plan['id']] ?? 0) ?></a>
                            </td>
                            <td>
                                <span
                                    class="badge rounded-pill ah-tag ah-tag-<?= $plan['is_active'] ? 'success' : 'danger' ?>"
                                ><?= esc(lang('Platform.' . ($plan['is_active'] ? 'plan_active' : 'plan_inactive'))) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-secondary" href="<?= $url ?>"><i class="bi bi-pencil-square" aria-hidden="true"></i> <?= esc(lang('Platform.edit')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<form method="post" action="<?= site_url('admin/plans') ?>">
    <?= csrf_field() ?>
    <section class="card ah-card">
        <div class="card-header ah-card-heading">
            <div>
                <h2><?= esc(lang('Platform.plan_modules')) ?></h2>
                <p class="small ah-muted mb-0"><?= esc(lang('Platform.plan_modules_help')) ?></p>
            </div>
        </div>
        <?php if ($modules): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle ah-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col"><?= esc(lang('Platform.module')) ?></th>
                            <?php foreach ($plans as $plan): ?>
                                <th scope="col" class="text-center"><?= esc($plan['name']) ?></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modules as $key => $module): ?>
                            <tr>
                                <td>
                                    <i class="bi <?= esc($module->icon(), 'attr') ?> me-1" aria-hidden="true"></i><strong><?= esc($module->name()) ?></strong><?php if ($module->description() !== ''): ?><small class="d-block ah-muted"><?= esc($module->description()) ?></small><?php endif ?>
                                </td>
                                <?php foreach ($plans as $plan): ?>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block mb-0">
                                            <input
                                                    type="checkbox"
                                                    class="form-check-input"
                                                    role="switch"
                                                    name="modules[<?= (int) $plan['id'] ?>][]"
                                                    value="<?= esc($key, 'attr') ?>"<?= in_array($key, $enabled[(int) $plan['id']] ?? [], true) ? ' checked' : '' ?>
                                                    aria-label="<?= esc($module->name() . ' — ' . $plan['name'], 'attr') ?>"
                                               >
                                        </div>
                                    </td>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-end">
                <button class="btn btn-primary">
                    <i class="bi bi-check2" aria-hidden="true"></i> <?= esc(lang('Platform.save')) ?>
                </button>
            </div>
        <?php else: ?>
            <div class="card-body text-center ah-muted py-4">
                <i class="bi bi-boxes fs-3 d-block mb-2" aria-hidden="true"></i><?= esc(lang('Platform.no_modules')) ?><br><code>php spark module:create</code>
            </div>
        <?php endif ?>
    </section>
</form>
<?= $this->endSection() ?>
