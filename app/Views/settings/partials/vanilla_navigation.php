<nav class="ah-member-tabs" aria-label="<?= esc(lang('Admin/Menu.settings'), 'attr') ?>">
    <?php foreach ($vanillaLinks as $link): ?>
        <?php if ($link['key'] === 'dashboard') {
        continue;
        } ?>
        <a href="<?= site_url($link['path']) ?>"<?= $vanillaActive === $link['key'] ? ' aria-current="page"' : '' ?>><i class="bi <?= esc($link['icon'], 'attr') ?>" aria-hidden="true"></i><?= esc($link['label']) ?></a>
    <?php endforeach ?>
</nav>
