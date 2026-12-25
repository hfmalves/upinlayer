<?php /** @var string $url @var list<array> $submissions @var bool $simulated @var bool $can */ $colors = ['accepted' => 'success', 'pending' => 'warning', 'rejected' => 'danger', 'failed' => 'danger']; ?>
<section class="card ah-card w-100 mb-3">
    <div class="card-body">
        <h2 class="h5"><?= esc(lang('Passports.registry')) ?></h2>
        <?php if ($simulated): ?>
            <div class="alert alert-warning"><?= esc(lang('Passports.registry_simulated')) ?></div>
        <?php endif ?>
        <?php foreach ($submissions as $row): ?>
            <div class="border-top py-2 d-flex flex-wrap align-items-center gap-2">
                <span class="badge text-bg-<?= $colors[$row['status']] ?>"><?= esc(lang('Passports.registry_' . $row['status'])) ?></span>
                <span><?= esc(lang('Passports.operation_' . $row['operation'])) ?> · <?= esc(lang('Passports.version')) ?> <?= (int) $row['version'] ?></span>
                <span class="ah-muted"><?= esc(platform_date($row['answered_at'] ?? $row['created_at'], true)) ?></span>
                <?php if ($row['reference']): ?>
                    <code class="text-break"><?= esc($row['reference']) ?></code>
                <?php endif ?>
                <?php if ($row['error']): ?>
                    <span class="text-danger text-break"><?= esc($row['error']) ?></span>
                <?php endif ?>
                <?php if ($can && $row['status'] !== 'accepted'): ?>
                    <form method="post" action="<?= $url ?>/registry/<?= (int) $row['id'] ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('Passports.registry_retry')) ?></button>
                    </form>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
</section>
