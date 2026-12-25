<?php /** @var list<array> $gaps @var array<string, string> $titles */ $colors = ['blocking' => 'danger', 'warning' => 'warning', 'recommendation' => 'secondary']; ?>
<ul class="list-unstyled mb-0">
    <?php foreach ($gaps as $gap): ?>
        <li class="py-1 text-break">
            <span class="badge text-bg-<?= $colors[$gap['level']] ?>"><?= esc(lang('Passports.level_' . $gap['level'])) ?></span>
            <?= esc($titles[$gap['field']] ?? $gap['field']) ?>: <?= esc(lang('Passports.reason_' . $gap['reason'])) ?>
            <span class="ah-muted">· <?= esc($gap['supplier'] === null ? lang('Passports.ours') : lang('Passports.waiting', [$gap['supplier']])) ?></span>
        </li>
    <?php endforeach ?>
</ul>
