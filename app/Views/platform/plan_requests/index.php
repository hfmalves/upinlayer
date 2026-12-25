<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php $price = static fn (?array $plan): string => $plan === null ? '—' : platform_money($plan['price_monthly'], $plan['currency']) . ' ' . lang('Billing.per_month'); ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<div class="ah-stack">
    <section class="card ah-card w-100">
        <div class="card-header ah-card-heading">
            <div>
                <h2><?= esc(lang('Platform.requests_waiting')) ?></h2>
                <p class="small ah-muted mb-0"><?= esc(lang('Platform.requests_help')) ?></p>
            </div>
        </div>
        <div class="card-body ah-stack">
            <?php foreach ($waiting as $request): $url = site_url('admin/plan-requests/' . $request['id']); ?>
                <form class="border rounded-3 p-3" method="post" action="<?= $url ?>/approve" novalidate>
                    <?= csrf_field() ?>
                    <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                        <div>
                            <a class="fw-semibold text-break" href="<?= site_url('admin/companies/' . $request['client_id']) ?>"><?= esc($request['company_name']) ?></a>
                            <small class="d-block ah-muted"><?= esc(lang('Platform.requested_by', [$request['user_name'], platform_date($request['created_at'], true)])) ?></small>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div>
                                <strong class="d-block"><?= esc($request['current']['name'] ?? '—') ?></strong>
                                <small class="ah-muted"><?= esc($price($request['current'])) ?></small>
                            </div>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            <div>
                                <strong class="d-block text-primary"><?= esc($request['plan_name']) ?></strong>
                                <small class="ah-muted"><?= esc($price($request['target'])) ?></small>
                            </div>
                        </div>
                    </div>
                    <?php foreach (['modules' => 'request_modules', 'over' => 'request_over'] as $effect => $text): ?>
                        <?php if ($request['effects'][$effect]): ?>
                            <p class="alert alert-warning py-2 mb-2"><?= esc(lang('Platform.' . $text, [implode(', ', $request['effects'][$effect])])) ?></p>
                        <?php endif ?>
                    <?php endforeach ?>
                    <label class="ah-field mb-3">
                        <span><?= esc(lang('Platform.request_answer')) ?></span>
                        <textarea class="form-control" name="answer" rows="2" maxlength="500"></textarea>
                    </label>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2" aria-hidden="true"></i> <?= esc(lang('Platform.request_approve')) ?></button>
                        <button class="btn btn-outline-danger" formaction="<?= $url ?>/refuse"><?= esc(lang('Platform.request_refuse')) ?></button>
                    </div>
                </form>
            <?php endforeach ?>
            <?php if (!$waiting): ?>
                <p class="text-center ah-muted py-3 mb-0"><?= esc(lang('Platform.requests_empty')) ?></p>
            <?php endif ?>
        </div>
    </section>
    <section class="card ah-card ah-data-panel w-100">
        <div class="card-header ah-card-heading">
            <div>
                <h2><?= esc(lang('Platform.requests_history')) ?></h2>
            </div>
        </div>
        <div class="card-body p-2">
            <div class="table-responsive overflow-y-hidden">
                <table class="table table-sm table-hover align-middle ah-table mb-0">
                    <thead>
                        <tr>
                            <?php foreach (['name', 'request_change', 'status', 'request_decided'] as $column): ?>
                                <th scope="col"><?= esc(lang('Platform.' . $column)) ?></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($decided as $request): ?>
                            <tr>
                                <td><a class="fw-semibold text-break" href="<?= site_url('admin/companies/' . $request['client_id']) ?>"><?= esc($request['company_name']) ?></a></td>
                                <td><?= esc($request['from_plan'] ?? '—') ?> → <?= esc($request['plan_name']) ?></td>
                                <td>
                                    <span class="badge rounded-pill ah-tag ah-tag-<?= ['approved' => 'success', 'refused' => 'danger'][$request['status']] ?? 'primary' ?>"><?= esc(lang('Platform.request_state_' . $request['status'])) ?></span>
                                    <?php if ($request['answer']): ?><small class="d-block ah-muted text-break"><?= esc($request['answer']) ?></small><?php endif ?>
                                </td>
                                <td><?= esc($request['decided_by'] ?? '—') ?><small class="d-block ah-muted"><?= esc(platform_date($request['decided_at'], true)) ?></small></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (!$decided): ?>
                            <tr>
                                <td colspan="4" class="text-center ah-muted py-4"><?= esc(lang('Platform.requests_history_empty')) ?></td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
            <?= view('layouts/partials/pager', ['pager' => $pager], ['saveData' => false]) ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
