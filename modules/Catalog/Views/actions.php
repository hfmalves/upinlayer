<?php
/** Buttons of a record, each one in its own form. @var list<array{0: string, 1: string, 2: string, 3: string, 4?: string}> $actions Address, text, color, icon and, for a simple link, "link" */
if ($actions === []) {
    return;
}
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($actions as $action): [$url, $text, $color, $icon] = $action; ?>
        <?php if (($action[4] ?? '') === 'link'): ?>
            <a class="btn btn-<?= $color ?>" href="<?= $url ?>"><i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= esc($text) ?></a>
        <?php else: ?>
            <form method="post" action="<?= $url ?>">
                <?= csrf_field() ?>
                <button class="btn btn-<?= $color ?>"><i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= esc($text) ?></button>
            </form>
        <?php endif ?>
    <?php endforeach ?>
</div>
