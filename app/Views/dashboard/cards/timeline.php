<?php /** items: icon, tone, title, text, date, and optionally url. @var array $card */ ?>
<?php if (!$card['items']): ?>
    <div class="dash-empty"><i class="bi bi-clock-history" aria-hidden="true"></i> <?= esc($card['empty'] ?? lang('Dashboard.no_data')) ?></div>
<?php else: ?>
    <ol class="dash-timeline">
        <?php foreach ($card['items'] as $item): ?>
            <li class="ah-dashboard-<?= $item['tone'] ?>">
                <i class="bi <?= $item['icon'] ?>" aria-hidden="true"></i>
                <div>
                    <?php if (isset($item['url'])): ?>
                        <a class="fw-semibold text-break" href="<?= esc($item['url'], 'attr') ?>"><?= esc($item['title']) ?></a>
                    <?php else: ?>
                        <span class="fw-semibold text-break"><?= esc($item['title']) ?></span>
                    <?php endif ?>
                    <small class="ah-muted d-block text-break"><?= esc($item['text']) ?></small>
                    <?php if ($item['date'] !== ''): ?>
                        <small class="ah-muted"><?= esc($item['date']) ?></small>
                    <?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
    </ol>
<?php endif ?>
