<?php /** @var string $url @var array $passport @var list<array> $versions @var array $actions @var int $blocking @var bool $without_schema @var bool $changed @var string $qr */ $public = $passport['current_version'] !== null; ?>
<?= view('Modules\Catalog\Views\actions', ['actions' => $actions], ['saveData' => false]) ?>
<?php if ($without_schema || $blocking > 0): ?>
    <div class="alert alert-warning">
        <?= esc($without_schema ? lang('Passports.no_schema') : lang('Passports.blocked', [$blocking])) ?>
        <?php if (auth_can('passports.readiness.view')): ?>
            <a href="<?= site_url('passports/readiness/' . (int) $passport['product_id']) ?>"><?= esc(lang('Passports.readiness')) ?></a>
        <?php endif ?>
    </div>
<?php elseif ($changed): ?>
    <div class="alert alert-info"><?= esc(lang('Passports.changed')) ?></div>
<?php endif ?>
<section class="card ah-card w-100 mb-3">
    <div class="card-body d-flex flex-wrap gap-4">
        <div style="width: 12rem"><?= $qr ?></div>
        <div class="flex-grow-1">
            <h2 class="h5"><?= esc(lang('Passports.qr')) ?></h2>
            <p class="text-break">
                <?php if ($public): ?>
                    <a href="<?= esc($passport['upi'], 'attr') ?>" target="_blank" rel="noopener"><?= esc($passport['upi']) ?></a>
                <?php else: ?>
                    <?= esc($passport['upi']) ?>
                <?php endif ?>
            </p>
            <p class="small ah-muted"><?= esc(lang($public ? 'Passports.qr_help' : 'Passports.qr_waiting')) ?></p>
            <div class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-secondary" href="<?= $url ?>/qr.svg" download>SVG</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $url ?>/qr.png" download>PNG</a>
            </div>
        </div>
    </div>
</section>
<?php if ($versions): ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body table-responsive">
            <h2 class="h5"><?= esc(lang('Passports.versions')) ?></h2>
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th><?= esc(lang('Passports.version')) ?></th>
                        <th><?= esc(lang('Passports.approved_at')) ?></th>
                        <th><?= esc(lang('Passports.published_at')) ?></th>
                        <th><?= esc(lang('Passports.checksum')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($versions as $version): ?>
                        <tr>
                            <td>
                                <?php if ($version['published_at']): ?>
                                    <a href="<?= esc($passport['upi'] . '/v/' . $version['version'], 'attr') ?>" target="_blank" rel="noopener"><?= (int) $version['version'] ?></a>
                                <?php else: ?>
                                    <?= (int) $version['version'] ?>
                                <?php endif ?>
                            </td>
                            <td><?= esc(platform_date($version['approved_at'], true)) ?></td>
                            <td><?= esc(platform_date($version['published_at'], true)) ?></td>
                            <td><code title="<?= esc($version['checksum'], 'attr') ?>"><?= esc(substr($version['checksum'], 0, 12)) ?></code></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif ?>
