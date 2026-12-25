<?php /** items: label, percent, text, tone, and optionally url, small and flag. @var array $card */ ?>
<?php if (!$card['items']): ?>
    <div class="dash-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= esc($card['empty'] ?? lang('Dashboard.no_data')) ?></div>
<?php else: ?>
    <ul class="dash-bars">
        <?php foreach ($card['items'] as $item): ?>
            <li class="ah-dashboard-<?= $item['tone'] ?>">
                <div class="d-flex align-items-baseline gap-2">
                    <?php if (isset($item['flag'])): ?>
                        <img src="<?= base_url('vendor/flag-icons/flags/4x3/' . $item['flag'] . '.svg') ?>" width="20" height="15" class="rounded-1 align-self-center" alt="">
                    <?php endif ?>
                    <span class="text-break flex-grow-1">
                        <?php if (isset($item['url'])): ?>
                            <a href="<?= esc($item['url'], 'attr') ?>"><?= esc($item['label']) ?></a>
                        <?php else: ?>
                            <?= esc($item['label']) ?>
                        <?php endif ?>
                        <?php if (($item['small'] ?? '') !== ''): ?>
                            <small class="ah-muted d-block"><?= esc($item['small']) ?></small>
                        <?php endif ?>
                    </span>
                    <strong class="text-nowrap"><?= esc($item['text']) ?></strong>
                </div>
                <div class="dash-bar" aria-hidden="true"><span style="width: <?= max(0, min(100, (int) $item['percent'])) ?>%"></span></div>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
