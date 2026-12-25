<?php /** @var string $over @var string $heading @var string $text @var array|null $gauge @var array $actions */ ?>
<section class="dash-hero">
    <div class="dash-hero-copy">
        <p class="dash-hero-over"><?= esc($over) ?></p>
        <h1><?= esc($heading) ?></h1>
        <p class="mb-0"><?= esc($text) ?></p>
        <?php if ($actions): ?>
            <nav class="dash-hero-actions" aria-label="<?= esc(lang('Dashboard.shortcuts'), 'attr') ?>">
                <?php foreach ($actions as $action): ?>
                    <a href="<?= esc($action['url'], 'attr') ?>"><i class="bi <?= $action['icon'] ?>" aria-hidden="true"></i> <?= esc($action['label']) ?></a>
                <?php endforeach ?>
            </nav>
        <?php endif ?>
    </div>
    <?php if ($gauge): $percent = max(0, min(100, (int) $gauge['percent'])); ?>
        <a class="dash-gauge"<?= isset($gauge['url']) ? ' href="' . esc($gauge['url'], 'attr') . '"' : '' ?>>
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <circle cx="60" cy="60" r="50" pathLength="100"></circle>
                <?php if ($percent > 0): ?>
                    <circle cx="60" cy="60" r="50" pathLength="100" stroke-dasharray="<?= $percent ?> 100"></circle>
                <?php endif ?>
            </svg>
            <strong><?= $percent ?>%</strong>
            <span><?= esc($gauge['label']) ?></span>
        </a>
    <?php endif ?>
</section>
