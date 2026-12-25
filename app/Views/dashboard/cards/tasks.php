<?php /** What waits for someone. items: text, count, icon, tone and url. @var array $card */ ?>
<?php if (!$card['items']): ?>
    <div class="dash-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= esc(lang('Dashboard.all_done')) ?></div>
<?php else: ?>
    <ul class="dash-tasks">
        <?php foreach ($card['items'] as $item): ?>
            <li class="ah-dashboard-<?= $item['tone'] ?>">
                <a href="<?= esc($item['url'], 'attr') ?>">
                    <span class="ah-dashboard-kpi-icon" aria-hidden="true"><i class="bi <?= $item['icon'] ?>"></i></span>
                    <span class="flex-grow-1"><?= esc($item['text']) ?></span>
                    <strong><?= (int) $item['count'] ?></strong>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
