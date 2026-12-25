<?php
/** @var array $format @var int $columns @var array{0: float, 1: float} $paper @var int $perPage @var int $copies @var int $skip @var list<array> $labels */
$mm = static fn (mixed $value): string => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') . 'mm';
$wide = (float) $format['width'] > (float) $format['height'] * 1.2;
$places = array_fill(0, $skip, null);
foreach (array_keys($labels) as $i) {
    array_push($places, ...array_fill(0, $copies, $i));
}
?>
<!doctype html>
<html lang="<?= esc(service('request')->getLocale(), 'attr') ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= esc(lang('Passports.print_labels')) ?></title>
        <style>
            @page { size: <?= $mm($paper[0]) ?> <?= $mm($paper[1]) ?>; margin: 0; }
            * { box-sizing: border-box; }
            body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #000; background: #e5e7eb; }
            .bar { position: sticky; top: 0; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 12px 16px; background: #fff; border-bottom: 1px solid #ccc; }
            .bar button { padding: 8px 16px; font-size: 16px; cursor: pointer; }
            .page {
                width: <?= $mm($paper[0]) ?>; height: <?= $mm($paper[1]) ?>; margin: 16px auto; background: #fff; overflow: hidden;
                padding: <?= $mm($format['margin_top']) ?> 0 0 <?= $mm($format['margin_left']) ?>;
                display: grid; align-content: start; justify-content: start;
                grid-template-columns: repeat(<?= $columns ?>, <?= $mm($format['width']) ?>); grid-auto-rows: <?= $mm($format['height']) ?>;
                gap: <?= $mm($format['gap_y']) ?> <?= $mm($format['gap_x']) ?>;
            }
            .label { display: flex; flex-direction: <?= $wide ? 'row' : 'column' ?>; align-items: center; justify-content: center; gap: 1mm; padding: 1mm; overflow: hidden; font-size: <?= (float) $format['font_size'] ?>pt; line-height: 1.2; }
            .label svg { width: <?= $mm($format['qr_size']) ?>; height: <?= $mm($format['qr_size']) ?>; flex: none; display: block; }
            .text { min-width: 0; <?= $wide ? 'flex: 1;' : 'width: 100%; text-align: center;' ?> overflow-wrap: anywhere; }
            .text div { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            .name, .price { font-weight: bold; }
            @media print {
                .bar { display: none; }
                body { background: none; }
                .page { margin: 0; break-after: page; }
                .page:last-child { break-after: auto; }
            }
        </style>
    </head>
    <body>
        <div class="bar">
            <button type="button" onclick="window.print()"><?= esc(lang('Passports.print')) ?></button>
            <span><?= esc(lang('Passports.print_help', [count($labels) * $copies])) ?></span>
        </div>
        <svg width="0" height="0" style="position: absolute" aria-hidden="true">
            <?php foreach ($labels as $i => $label): ?><?= str_replace(['<svg ', '</svg>'], ['<symbol id="qr' . $i . '" ', '</symbol>'], $label['qr']) ?><?php endforeach ?>
        </svg>
        <?php foreach (array_chunk($places, $perPage) as $page): ?>
            <section class="page">
                <?php foreach ($page as $i): ?>
                    <?php if ($i === null): ?>
                        <div class="label"></div>
                    <?php else: ?>
                        <div class="label">
                            <svg role="img" aria-label="QR"><use href="#qr<?= $i ?>"></use></svg>
                            <?php if ($labels[$i]['lines']): ?>
                                <div class="text"><?php foreach ($labels[$i]['lines'] as $kind => $line): ?><div class="<?= $kind ?>"><?= esc($line) ?></div><?php endforeach ?></div>
                            <?php endif ?>
                        </div>
                    <?php endif ?>
                <?php endforeach ?>
            </section>
        <?php endforeach ?>
    </body>
</html>
