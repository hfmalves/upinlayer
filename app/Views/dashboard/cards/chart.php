<?php
/**
 * kind: donut or columns; labels; series: [name, data and tone] (a donut has one, with "tones" for its parts).
 *
 * @var array $card
 */
$donut = $card['kind'] === 'donut';
$total = array_sum(array_merge(...array_column($card['series'], 'data')));
$data = json_encode(['kind' => $card['kind'], 'labels' => $card['labels'], 'series' => $card['series'], 'tones' => $card['tones'] ?? [], 'total' => $total, 'text' => $card['text'] ?? ''], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
?>
<?php if ($total === 0): ?>
    <div class="dash-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i> <?= esc(lang('Dashboard.no_data')) ?></div>
<?php else: ?>
    <div class="dash-chart<?= $donut ? ' dash-chart-donut' : '' ?>" data-dash-chart="<?= esc($data, 'attr') ?>" aria-hidden="true"></div>
    <?php if ($donut): ?>
        <ul class="dash-legend">
            <?php foreach ($card['labels'] as $i => $label): ?>
                <li class="ah-dashboard-<?= $card['tones'][$i] ?>"><i aria-hidden="true"></i><span><?= esc($label) ?></span><strong><?= (int) $card['series'][0]['data'][$i] ?></strong></li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <ul class="visually-hidden">
            <?php foreach ($card['series'] as $line): foreach ($card['labels'] as $i => $label): if ($line['data'][$i]): ?>
                <li><?= esc("{$label}, {$line['name']}: {$line['data'][$i]}") ?></li>
            <?php endif; endforeach; endforeach ?>
        </ul>
    <?php endif ?>
<?php endif ?>
