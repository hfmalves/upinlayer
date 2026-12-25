<?php

namespace Modules\Passports\Services;

use Config\App;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Services\Translations;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;

/** Takes the picture of the data of a passport, which stays as it was when approved. */
final class PassportContent
{
    /** @return array{blocking: int, schema: array|null, payload: array|null, checksum: string|null} */
    public static function of(array $passport): array
    {
        $readiness = new Readiness();
        $product = model(ProductModel::class, false)->find($passport['product_id']);
        $result = Translations::in(null, static fn (): array => (new Readiness())->of([$product]))[(int) $product['id']];
        if (!$result['schema']) {
            return ['blocking' => $result['blocking'], 'schema' => null, 'payload' => null, 'checksum' => null];
        }
        $batch = $passport['batch_id'] ? model(BatchModel::class, false)->find($passport['batch_id']) : null;
        $item = $passport['item_id'] ? model(ItemModel::class, false)->find($passport['item_id']) : null;
        $variant = $item && $item['variant_id'] ? model(VariantModel::class, false)->find($item['variant_id']) : null;
        $data = $result['data'];
        // The passport of one batch or piece does not speak about the others.
        if ($batch) {
            $data[ProductData::BATCHES] = self::only($data[ProductData::BATCHES] ?? [], 'code', $batch['code']);
        }
        if ($variant) {
            $data[ProductData::VARIANTS] = self::only($data[ProductData::VARIANTS] ?? [], 'sku', $variant['sku']);
        }
        $gaps = array_column($result['gaps'], 'reason', 'field');
        $titles = self::titles();
        $others = self::translated($product);
        $fields = [];
        foreach ($readiness->fields($result['schema']) as $field) {
            $value = $data[$field['field']] ?? '';
            if ($value === '' || $value === []) {
                continue;
            }
            $fields[] = [
                'key' => $field['field'],
                'titles' => $titles[$field['field']] ?? [],
                'access' => $field['access'],
                'value' => $value,
                // Only simple texts change with the language.
                'translations' => is_string($value) ? array_filter(
                    array_map(static fn (array $data): string => (string) ($data[$field['field']] ?? ''), $others),
                    static fn (string $text): bool => $text !== '' && $text !== $value,
                ) : [],
                'proved' => $field['needs_evidence'] && !isset($gaps[$field['field']]),
            ];
        }
        $payload = [
            'uid' => $passport['uid'],
            'upi' => $passport['upi'],
            'granularity' => $passport['granularity'],
            'name' => $product['name'],
            'names' => array_map(static fn (array $data): string => $data['product.name'], $others),
            'batch' => $batch['code'] ?? null,
            'serial' => $item['serial'] ?? null,
            'schema' => [
                'name' => $result['schema']['name'],
                'version' => (int) $result['schema']['version'],
                'legal_source' => $result['schema']['legal_source'],
            ],
            'fields' => $fields,
        ];

        return [
            'blocking' => $result['blocking'],
            'schema' => $result['schema'],
            'payload' => $payload,
            'checksum' => hash('sha256', self::encode($payload)),
        ];
    }

    public static function encode(array $payload): string
    {
        return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** What anyone can see. Restricted fields are removed here, not hidden in the page. */
    public static function visible(array $payload, string $locale): array
    {
        $fields = [];
        foreach ($payload['fields'] as $field) {
            if ($field['access'] === 'public') {
                $fields[] = [
                    'key' => $field['key'],
                    'title' => $field['titles'][$locale] ?? $field['key'],
                    'value' => $field['translations'][$locale] ?? $field['value'],
                    'proved' => $field['proved'],
                ];
            }
        }

        $name = $payload['names'][$locale] ?? $payload['name'];
        unset($payload['names']);

        return ['fields' => $fields, 'name' => $name] + $payload;
    }

    /** Texts of the product in the other languages of the company. @return array<string, array<string, mixed>> */
    private static function translated(array $product): array
    {
        $language = service('language');
        $current = $language->getLocale();
        $data = [];
        try {
            foreach (array_slice(Translations::languages(), 1) as $locale) {
                $language->setLocale($locale);
                $data[$locale] = Translations::in($locale, static fn (): array => (new ProductData())->of([$product]))[(int) $product['id']];
            }
        } finally {
            $language->setLocale($current);
        }

        return $data;
    }

    /** Names of the fields in every language, because they can change later. @return array<string, array<string, string>> */
    private static function titles(): array
    {
        $language = service('language');
        $current = $language->getLocale();
        $titles = [];
        try {
            foreach (config(App::class)->supportedLocales as $locale) {
                $language->setLocale($locale);
                foreach ((new ProductData())->titles() as $key => $title) {
                    $titles[$key][$locale] = $title;
                }
            }
        } finally {
            $language->setLocale($current);
        }

        return $titles;
    }

    private static function only(array $rows, string $key, string $value): array
    {
        return array_values(array_filter($rows, static fn (array $row): bool => ($row[$key] ?? null) === $value));
    }
}
