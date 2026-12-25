<?php /** @var array $passport @var array $content @var array $version @var array<int, array> $versions @var bool $withdrawn */ $old = (int) $version['version'] !== (int) $passport['current_version']; ?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<p class="text-body-secondary mb-1"><?= esc(lang('Passports.public_title')) ?></p>
<h1 class="h3 text-break"><?= esc($content['name']) ?></h1>
<?php if ($content['batch'] || $content['serial']): ?>
    <p>
        <?php if ($content['batch']): ?><?= esc(lang('Passports.batch_id')) ?>: <strong><?= esc($content['batch']) ?></strong><?php endif ?>
        <?php if ($content['serial']): ?>· <?= esc(lang('Passports.serial')) ?>: <strong><?= esc($content['serial']) ?></strong><?php endif ?>
    </p>
<?php endif ?>
<?php if ($photos): ?>
    <div class="row g-2 mb-3">
        <?php foreach ($photos as $photo): ?>
            <div class="col-6 col-md-3">
                <img class="img-fluid rounded w-100" style="aspect-ratio: 1; object-fit: contain" src="<?= esc($photo, 'attr') ?>" alt="<?= esc($content['name'], 'attr') ?>">
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?php if ($withdrawn): ?>
    <div class="alert alert-danger"><?= esc(lang('Passports.withdrawn_help')) ?></div>
<?php endif ?>
<?php if ($old): ?>
    <div class="alert alert-warning">
        <?= esc(lang('Passports.old_version')) ?>
        <a href="<?= site_url('p/' . $passport['uid']) ?>"><?= esc(lang('Passports.see_current')) ?></a>
    </div>
<?php endif ?>
<?php foreach ($content['fields'] as $field): ?>
    <section class="card mb-3">
        <div class="card-body">
            <h2 class="h6 d-flex flex-wrap gap-2">
                <?= esc($field['title']) ?>
                <?php if ($field['proved']): ?>
                    <span class="badge text-bg-success"><i class="bi bi-patch-check" aria-hidden="true"></i> <?= esc(lang('Passports.proved')) ?></span>
                <?php endif ?>
            </h2>
            <?php if (is_string($field['value'])): ?>
                <p class="mb-0 text-break"><?= nl2br(esc($field['value'])) ?></p>
            <?php else: ?>
                <?php foreach ($field['value'] as $row): ?>
                    <dl class="row mb-0 border-top pt-2">
                        <?php foreach ($row as $key => $value): ?>
                            <dt class="col-sm-4 fw-normal text-body-secondary"><?= esc(lang('Passports.key_' . $key)) ?></dt>
                            <dd class="col-sm-8 mb-1 text-break"><?= esc($value) ?></dd>
                        <?php endforeach ?>
                    </dl>
                <?php endforeach ?>
            <?php endif ?>
        </div>
    </section>
<?php endforeach ?>
<footer class="small text-body-secondary">
    <p class="mb-1">
        <?= esc(lang('Passports.version')) ?> <?= (int) $version['version'] ?> · <?= esc(platform_date($version['published_at'], false)) ?>
        <?php foreach ($versions as $number => $row): if ($number !== (int) $version['version']): ?>
            · <a href="<?= site_url("p/{$passport['uid']}/v/{$number}") ?>"><?= esc(lang('Passports.version')) ?> <?= $number ?></a>
        <?php endif; endforeach ?>
        · <a href="<?= esc(current_url() . '?format=json', 'attr') ?>">JSON</a>
    </p>
    <p class="text-break mb-0"><?= esc(lang('Passports.checksum')) ?>: <?= esc($version['checksum']) ?></p>
</footer>
<?= $this->endSection() ?>
