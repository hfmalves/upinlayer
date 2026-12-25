<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php
$jobName = static function (string $job): string {
    $key = 'Jobs.names.' . substr(strrchr('\\' . $job, '\\'), 1);
    $label = lang($key);

    return $label === $key ? substr($key, 11) : $label;
};
?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
</div>
<div class="row g-3 align-items-start">
    <div class="col-lg-8">
        <section class="card ah-card ah-data-panel ah-data-showcase w-100">
            <header class="card-header ah-card-heading py-2 px-3">
                <div>
                    <h2 class="h5 mb-1"><?= esc(lang('Jobs.failed')) ?></h2>
                    <p class="small mb-0 ah-muted"><?= esc(lang('Jobs.failed_help')) ?></p>
                </div>
            </header>
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle ah-table mb-0">
                        <thead>
                            <tr>
                                <?php foreach (['job', 'company', 'date', 'error'] as $column): ?>
                                    <th scope="col"><?= esc(lang('Jobs.' . $column)) ?></th>
                                <?php endforeach ?>
                                <th scope="col" class="text-end"><?= esc(lang('Platform.actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($failed as $row): ?>
                                <tr>
                                    <td><?= esc($jobName($row['job'])) ?></td>
                                    <td><?= esc($row['company'] ?? lang('Platform.area')) ?></td>
                                    <td class="text-nowrap"><?= esc(platform_date($row['reserved_at'], true)) ?></td>
                                    <td class="small text-break"><?= esc($row['last_error']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <?php foreach (['retry' => 'btn-outline-primary', 'discard' => 'btn-outline-secondary'] as $action => $style): ?>
                                            <form
                                                class="d-inline"
                                                method="post"
                                                action="<?= site_url('admin/jobs/' . $row['id'] . '/' . $action) ?>"
                                            >
                                                <?= csrf_field() ?>
                                                <button class="btn <?= $style ?>">
                                                    <?= esc(lang('Jobs.' . $action)) ?>
                                                </button>
                                            </form>
                                        <?php endforeach ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                            <?php if (!$failed): ?>
                                <tr>
                                    <td colspan="5" class="text-center ah-muted py-4">
                                        <?= esc(lang('Jobs.empty')) ?>
                                    </td>
                                </tr>
                            <?php endif ?>
                        </tbody>
                    </table>
                </div>
                <?= $pager->getPageCount() > 1 ? $pager->links() : '' ?>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card ah-card">
            <div class="card-header ah-card-heading">
                <div>
                    <h2><?= esc(lang('Jobs.worker')) ?></h2>
                </div>
                <span class="badge rounded-pill ah-tag ah-tag-<?= $active ? 'success' : 'warning' ?>"><?= esc(lang('Jobs.' . ($active ? 'running' : 'stopped'))) ?></span>
            </div>
            <div class="card-body">
                <?php if (!$active): ?>
                    <p class="small ah-muted"><?= esc(lang('Jobs.stopped_help')) ?></p>
                    <p><code>* * * * * php spark jobs:work</code></p>
                <?php endif ?>
                <?php if (!$hasKey): ?>
                    <p class="small ah-muted"><?= esc(lang('Jobs.key_help')) ?></p>
                    <p><code>php spark key:generate</code></p>
                <?php endif ?>
                <dl class="mb-0">
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <dt class="fw-normal ah-muted"><?= esc(lang('Jobs.last_seen')) ?></dt>
                        <dd class="mb-0"><?= esc(platform_date($seenAt, true)) ?></dd>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <dt class="fw-normal ah-muted"><?= esc(lang('Jobs.waiting')) ?></dt>
                        <dd class="mb-0"><?= (int) $waiting ?></dd>
                    </div>
                    <?php foreach ($daily as $job => $lastRun): ?>
                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                            <dt class="fw-normal ah-muted"><?= esc($jobName($job)) ?></dt>
                            <dd class="mb-0 text-end"><?= esc(platform_date($lastRun, true)) ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
