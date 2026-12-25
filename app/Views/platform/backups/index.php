<?php /** @var list<array> $backups @var bool $late @var bool $active @var bool $protected @var bool $copied @var int $days @var int $months */ ?>
<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<div class="ah-page-heading mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
    <form method="post" action="<?= site_url('admin/backups') ?>">
        <?= csrf_field() ?>
        <button class="btn btn-primary"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> <?= esc(lang('Backups.now')) ?></button>
    </form>
</div>
<?php if ($late): ?>
    <div class="alert alert-warning" role="alert"><?= esc(lang('Backups.late')) ?></div>
<?php endif ?>
<div class="row g-3 align-items-start">
    <div class="col-lg-8">
        <section class="card ah-card ah-data-panel ah-data-showcase w-100">
            <div class="card-body p-2 table-responsive">
                <table class="table table-sm table-hover align-middle ah-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col"><?= esc(lang('Backups.date')) ?></th>
                            <th scope="col"><?= esc(lang('Backups.size')) ?></th>
                            <?php if ($copied): ?><th scope="col"><?= esc(lang('Backups.second')) ?></th><?php endif ?>
                            <th scope="col" class="text-end"><?= esc(lang('Platform.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $row): ?>
                            <tr>
                                <td><?= esc(platform_date($row['date'], true)) ?></td>
                                <td><?= esc(number_format($row['size'] / 1048576, 1)) ?> MB</td>
                                <?php if ($copied): ?>
                                    <td><span class="badge rounded-pill ah-tag ah-tag-<?= $row['copied'] ? 'success' : 'warning' ?>"><?= esc(lang('Backups.' . ($row['copied'] ? 'yes' : 'no'))) ?></span></td>
                                <?php endif ?>
                                <td class="text-end">
                                    <form method="post" action="<?= site_url('admin/backups/' . $row['name']) ?>" data-download>
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('Backups.download')) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (!$backups): ?>
                            <tr><td colspan="4" class="text-center ah-muted py-4"><?= esc(lang('Backups.empty')) ?></td></tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card ah-card">
            <div class="card-body">
                <h2 class="h5"><?= esc(lang('Backups.state')) ?></h2>
                <ul class="list-unstyled mb-3">
                    <?php foreach (['worker' => $active, 'password' => $protected, 'copy' => $copied] as $key => $good): ?>
                        <li class="d-flex gap-2 py-2 border-bottom">
                            <i class="bi <?= $good ? 'bi-check-circle text-success' : 'bi-exclamation-triangle text-warning' ?>" aria-hidden="true"></i>
                            <span><?= esc(lang('Backups.' . $key . ($good ? '_on' : '_off'))) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
                <p class="small ah-muted"><?= esc(lang('Backups.kept', [$days, $months])) ?></p>
                <p class="small ah-muted mb-2"><?= esc(lang('Backups.env_help')) ?></p>
                <p class="mb-0"><code>php spark backup:restore</code></p>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
