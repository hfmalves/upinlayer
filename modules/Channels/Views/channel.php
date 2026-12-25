<?php
/** Actions, lists and history of a channel. @var array $channel @var array $counts @var int $pending @var array $runs @var array $can @var string|null $next */
helper('platform');
$url = site_url('channels/' . (int) $channel['id']);
$file = in_array($channel['connection'], ['file', 'sheet'], true);
$busy = array_intersect(array_column($runs, 'status'), ['queued', 'running']) !== [];
$colors = ['queued' => 'secondary', 'running' => 'info', 'done' => 'success', 'partial' => 'warning', 'failed' => 'danger'];
?>
<?php if ($pending > 0): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="status">
        <span><?= esc(lang('Channels.pending', [$pending])) ?></span>
        <a class="btn btn-sm btn-warning" href="<?= $url ?>/names"><?= esc(lang('Channels.solve')) ?></a>
    </div>
<?php endif ?>
<?php if ($next !== null): ?>
    <div class="alert alert-<?= service('jobs')->workerIsActive() ? 'info' : 'warning' ?>" role="status">
        <i class="bi bi-clock" aria-hidden="true"></i> <?= esc(lang('Channels.next_import', [platform_date($next, true)])) ?>
        <?php if (!service('jobs')->workerIsActive()): ?><strong><?= esc(lang('Channels.schedule_stopped')) ?></strong><?php endif ?>
    </div>
<?php endif ?>
<div class="row g-3 mb-3">
    <?php if ($can['database']): ?>
        <div class="col-lg-6">
            <section class="card ah-card h-100">
                <div class="card-body d-flex flex-column gap-2">
                    <h2 class="h5 mb-0"><?= esc(lang('Channels.database')) ?></h2>
                    <p class="small ah-muted mb-0"><?= esc(lang('Channels.database_help')) ?></p>
                    <div class="mt-auto">
                        <a class="btn btn-outline-primary" href="<?= $url ?>/database">
                            <i class="bi bi-database-check" aria-hidden="true"></i> <?= esc(lang('Channels.db_open')) ?>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    <?php endif ?>
    <?php if ($can['import']): ?>
        <div class="col-lg-6">
            <form
                class="card ah-card h-100"
                method="post"
                action="<?= $url ?>/import"
                enctype="multipart/form-data"
                novalidate
            >
                <div class="card-body d-flex flex-column gap-2">
                    <?= csrf_field() ?>
                    <h2 class="h5 mb-0"><?= esc(lang('Channels.direction_import')) ?></h2>
                    <?php if ($file): ?>
                        <input
                            type="file"
                            class="form-control"
                            name="file"
                            accept="<?= $channel['connection'] === 'sheet' ? '.csv,.xlsx' : '.xml,application/xml,text/xml' ?>"
                            aria-label="<?= esc(lang('Channels.connection_' . $channel['connection']), 'attr') ?>"
                        >
                    <?php endif ?>
                    <p class="small ah-muted mb-0"><?= esc(lang('Channels.import_help')) ?></p>
                    <div class="mt-auto">
                        <button class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i> <?= esc(lang('Channels.import_now')) ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif ?>
    <?php if ($can['export']): ?>
        <div class="col-lg-6">
            <form
                class="card ah-card h-100"
                method="post"
                action="<?= $url ?>/export"
                <?= $file ? 'data-download' : '' ?>
            >
                <div class="card-body d-flex flex-column gap-2">
                    <?= csrf_field() ?>
                    <h2 class="h5 mb-0"><?= esc(lang('Channels.direction_export')) ?></h2>
                    <p class="small ah-muted mb-0"><?= esc(lang('Channels.export_help')) ?></p>
                    <div class="mt-auto">
                        <button class="btn btn-primary">
                            <i class="bi bi-box-arrow-up" aria-hidden="true"></i>
                            <?= esc(lang($file ? 'Channels.download' : 'Channels.export_now')) ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif ?>
</div>
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="<?= esc(lang('Channels.lists'), 'attr') ?>">
    <?php foreach (['names' => 'names', 'products' => 'product_codes', 'variants' => 'variant_codes'] as $path => $text): ?>
        <a class="btn btn-outline-secondary" href="<?= "{$url}/{$path}" ?>">
            <?= esc(lang('Channels.' . $text)) ?> <span class="badge text-bg-secondary"><?= $counts[$path] ?></span>
        </a>
    <?php endforeach ?>
</nav>
<?php if ($runs): ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body">
            <h2 class="h5"><?= esc(lang('Channels.history')) ?></h2>
            <?php if ($busy): ?>
                <a class="btn btn-sm btn-outline-secondary mb-2" href="<?= $url ?>"><?= esc(lang('Channels.see_progress')) ?></a>
            <?php endif ?>
            <ul class="list-unstyled mb-0">
                <?php foreach ($runs as $run): $errors = json_decode((string) $run['details'], true) ?: []; ?>
                    <li class="border-top py-2">
                        <span class="badge text-bg-<?= $colors[$run['status']] ?>"><?= esc(lang('Channels.run_' . $run['status'])) ?></span>
                        <span class="ms-1"><?= esc($run['created_at']) ?> · <?= esc(lang('Channels.direction_' . $run['direction'])) ?></span>
                        <span class="ah-muted">
                            <?= esc(
                                $run['direction'] === 'import'
                                    ? lang('Channels.imported', [$run['created'], $run['updated'], $run['failed']])
                                    : lang('Channels.exported', [$run['total']]),
                            ) ?>
                        </span>
                        <?php if ($errors): ?>
                            <details class="mt-1">
                                <summary><?= esc(lang('Channels.see_errors')) ?></summary>
                                <ul class="small text-break mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= esc($error) ?></li>
                                    <?php endforeach ?>
                                </ul>
                            </details>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>
