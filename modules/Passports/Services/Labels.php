<?php

namespace Modules\Passports\Services;

use Modules\Catalog\Models\ProductModel;
use Modules\Passports\Models\LabelModel;

/** Formats of labels, and what goes in each label. Sizes in millimetres. */
final class Labels
{
    /** Paper of a sheet; a roll has one label in each page. */
    public const PAPERS = ['a4' => [210, 297], 'letter' => [215.9, 279.4]];
    public const MIN_QR = 10;

    /** The usual ones, to print without configuring anything. */
    private const STANDARD = [
        's1' => ['50 × 30 mm', 'roll', 50, 30, 0, 0, 0, 0, 24, 7],
        's2' => ['40 × 60 mm', 'roll', 40, 60, 0, 0, 0, 0, 32, 8],
        's3' => ['A4 · 70 × 37 mm (3 × 8)', 'a4', 70, 37, 0.5, 0, 0, 0, 28, 8],
        's4' => ['A4 · 63.5 × 38.1 mm (3 × 7)', 'a4', 63.5, 38.1, 15.15, 7.25, 2.5, 0, 28, 8],
        's5' => ['A4 · 38.1 × 21.2 mm (5 × 13)', 'a4', 38.1, 21.2, 10.7, 4.75, 2.5, 0, 17, 5],
    ];

    /** @return array<string, array> By id; those of the system start with "s". */
    public static function all(): array
    {
        $formats = [];
        foreach (model(LabelModel::class, false)->orderBy('name')->findAll() as $row) {
            $formats[$row['id']] = $row;
        }
        foreach (self::STANDARD as $id => $values) {
            $formats[$id] = array_combine(['name', 'paper', 'width', 'height', 'margin_top', 'margin_left', 'gap_x', 'gap_y', 'qr_size', 'font_size'], $values)
                + ['show_name' => 1, 'show_sku' => 1, 'show_batch' => 1, 'show_price' => 0, 'show_company' => 0, 'text' => null];
        }

        return $formats;
    }

    /** @return array{0: int, 1: int} Columns and rows of a page. */
    public static function grid(array $format): array
    {
        if (!isset(self::PAPERS[$format['paper']])) {
            return [1, 1];
        }
        [$width, $height] = self::PAPERS[$format['paper']];
        // Half a millimetre of tolerance: printed labels are sold with rounded sizes.
        $fit = static fn (float $space, float $size, float $gap): int => $size <= 0 ? 0 : (int) floor(($space + $gap + 0.5) / ($size + $gap));

        return [
            $fit($width - (float) $format['margin_left'], (float) $format['width'], (float) $format['gap_x']),
            $fit($height - (float) $format['margin_top'], (float) $format['height'], (float) $format['gap_y']),
        ];
    }

    /** @param list<array> $passports @return list<array{qr: string, lines: array<string, string>}> */
    public static function of(array $passports, array $format, string $company): array
    {
        $products = $passports === [] ? [] : array_column(
            model(ProductModel::class, false)->whereIn('id', array_unique(array_column($passports, 'product_id')))->findAll(),
            null,
            'id',
        );
        $labels = [];
        foreach ($passports as $passport) {
            $product = $products[$passport['product_id']] ?? ['name' => $passport['name'], 'sku' => '', 'price' => null, 'currency' => null];
            // The name of a passport is "product · batch · serial".
            $batch = str_starts_with($passport['name'], $product['name'] . ' · ') ? substr($passport['name'], strlen($product['name'] . ' · ')) : '';
            $lines = [
                'company' => $format['show_company'] ? $company : '',
                'name' => $format['show_name'] ? $product['name'] : '',
                'sku' => $format['show_sku'] ? $product['sku'] : '',
                'batch' => $format['show_batch'] ? $batch : '',
                'price' => $format['show_price'] && $product['price'] !== null ? platform_money($product['price'], $product['currency']) : '',
                'text' => (string) $format['text'],
            ];
            $labels[] = [
                'qr' => (new QrCode($passport['upi']))->svg(),
                'lines' => array_filter($lines, static fn (string $line): bool => $line !== ''),
            ];
        }

        return $labels;
    }
}
