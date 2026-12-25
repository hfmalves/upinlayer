<?php /** A path with the records in each step. items: label, count and tone. @var array $card */ $total = max(1, array_sum(array_column($card['items'], 'count'))); ?>
<div class="dash-share" aria-hidden="true">
    <?php foreach ($card['items'] as $item): if ($item['count'] > 0): ?>
        <span class="ah-dashboard-<?= $item['tone'] ?>" style="flex-grow: <?= (int) $item['count'] ?>"></span>
    <?php endif; endforeach ?>
</div>
<ol class="dash-steps">
    <?php foreach ($card['items'] as $item): ?>
        <li class="ah-dashboard-<?= $item['tone'] ?>">
            <span><?= esc($item['label']) ?></span>
            <strong><?= (int) $item['count'] ?></strong>
            <small><?= (int) round($item['count'] * 100 / $total) ?>%</small>
        </li>
    <?php endforeach ?>
</ol>
