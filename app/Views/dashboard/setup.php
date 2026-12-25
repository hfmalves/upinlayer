<?php /** First steps still to do. @var array{done: int, total: int, next: list<array>} $setup */ $percent = (int) round($setup['done'] * 100 / $setup['total']); $first = $setup['next'][0]; ?>
<section class="card ah-card w-100">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
                <h2 class="h5 mb-1"><?= esc(lang('Setup.title')) ?></h2>
                <p class="ah-muted mb-0"><?= esc(lang('Setup.progress', [$setup['done'], $setup['total']])) ?></p>
            </div>
            <a class="btn btn-sm btn-link" href="<?= site_url('setup') ?>"><?= esc(lang('Setup.see_steps')) ?></a>
        </div>
        <div class="progress mb-3" role="progressbar" aria-label="<?= esc(lang('Setup.title'), 'attr') ?>" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100" style="height: .5rem">
            <div class="progress-bar" style="width: <?= $percent ?>%"></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <span class="ah-avatar ah-avatar-blue flex-shrink-0" aria-hidden="true"><i class="bi <?= $first['icon'] ?>"></i></span>
            <div class="flex-grow-1" style="min-width: 12rem">
                <strong><?= esc($first['title']) ?></strong>
                <p class="mb-0 ah-muted"><?= esc($first['help']) ?></p>
            </div>
            <a class="btn btn-primary" href="<?= esc($first['url'], 'attr') ?>"><?= esc(lang('Setup.start')) ?></a>
        </div>
    </div>
</section>
