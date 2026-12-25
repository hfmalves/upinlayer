<?php /** @var array $channel @var string|null $error @var list<string> $names @var array $columns @var array $rows @var array $fields @var array $titles */ $url = site_url('channels/' . (int) $channel['id']); ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
    <nav class="ah-page-section ms-auto" aria-label="Breadcrumb">
        <ol>
            <li><a href="<?= site_url('channels') ?>"><?= esc(lang('Channels.channels')) ?></a></li>
            <li><a href="<?= $url ?>"><?= esc($channel['name']) ?></a></li>
            <li aria-current="page"><?= esc($title) ?></li>
        </ol>
    </nav>
</div>
<?php if ($error !== null): ?>
    <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
<?php else: ?>
    <div class="alert alert-success" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i> <?= esc(lang('Channels.db_connected')) ?></div>
<?php endif ?>
<div class="row g-3 align-items-start">
    <?php if ($names): ?>
        <div class="col-lg-4">
            <form class="card ah-card w-100" method="post" action="<?= $url ?>/database/view">
                <div class="card-body d-flex flex-column gap-2">
                    <?= csrf_field() ?>
                    <label class="ah-field w-100">
                        <span><?= esc(lang('Channels.db_view')) ?></span>
                        <input class="form-control" name="view" list="database-names" maxlength="257" autocomplete="off" value="<?= esc((string) $channel['db_view'], 'attr') ?>">
                    </label>
                    <datalist id="database-names">
                        <?php foreach ($names as $name): ?><option value="<?= esc($name, 'attr') ?>"></option><?php endforeach ?>
                    </datalist>
                    <p class="small ah-muted mb-0"><?= esc(lang('Channels.db_view_choose', [count($names)])) ?></p>
                    <div><button class="btn btn-primary"><?= esc(lang('Channels.db_use_view')) ?></button></div>
                </div>
            </form>
        </div>
    <?php endif ?>
    <?php if ($columns): ?>
        <div class="col-lg-8">
            <form class="card ah-card w-100" method="post" action="<?= $url ?>/database/fields">
                <div class="card-body">
                    <?= csrf_field() ?>
                    <h2 class="h5"><?= esc(lang('Channels.suggested')) ?></h2>
                    <?php if ($fields): ?>
                        <ul class="list-unstyled">
                            <?php foreach ($fields as $field => $column): ?>
                                <li class="border-top py-1"><code><?= esc($column) ?></code> <i class="bi bi-arrow-right" aria-hidden="true"></i> <?= esc($titles[$field] ?? $field) ?></li>
                            <?php endforeach ?>
                        </ul>
                        <p class="small ah-muted"><?= esc(lang('Channels.suggested_help')) ?></p>
                        <button class="btn btn-primary"><?= esc(lang('Channels.use_suggested')) ?></button>
                    <?php else: ?>
                        <p class="mb-0"><?= esc(lang('Channels.nothing_suggested')) ?></p>
                    <?php endif ?>
                </div>
            </form>
        </div>
        <div class="col-12">
            <section class="card ah-card w-100">
                <div class="card-body">
                    <h2 class="h5"><?= esc(lang('Channels.db_sample')) ?></h2>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead>
                                <tr><?php foreach ($columns as $column => $type): ?><th scope="col" class="text-nowrap"><?= esc((string) $column) ?></th><?php endforeach ?></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr><?php foreach ($columns as $column => $type): ?><td><?= esc(mb_strimwidth($row[\Modules\Channels\Services\Spreadsheet::name((string) $column)] ?? '', 0, 60, '…')) ?></td><?php endforeach ?></tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
