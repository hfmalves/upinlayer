<?php /** items: title, small, image, url, badge and tone. @var array $card */ ?>
<div class="dash-photos">
    <?php foreach ($card['items'] as $item): ?>
        <a class="ah-dashboard-<?= $item['tone'] ?>" href="<?= esc($item['url'], 'attr') ?>">
            <span class="dash-photo">
                <?php if ($item['image']): ?>
                    <img src="<?= esc($item['image'], 'attr') ?>" loading="lazy" alt="">
                <?php else: ?>
                    <i class="bi bi-image" aria-hidden="true"></i>
                <?php endif ?>
                <?php if ($item['badge'] !== ''): ?>
                    <em><?= esc($item['badge']) ?></em>
                <?php endif ?>
            </span>
            <strong><?= esc($item['title']) ?></strong>
            <small><?= esc($item['small']) ?></small>
        </a>
    <?php endforeach ?>
</div>
