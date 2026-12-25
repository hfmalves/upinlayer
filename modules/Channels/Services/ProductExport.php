<?php

namespace Modules\Channels\Services;

use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;
use Modules\Catalog\Services\Photos;
use Modules\Catalog\Services\Translations;
use Modules\Channels\Models\FieldModel;
use Modules\Channels\Models\PriceModel;
use Modules\Channels\Models\ProductCodeModel;
use Modules\Channels\Models\VariantCodeModel;

/** The active products, with the fields, names and codes of a channel. */
final class ProductExport
{
    private const BLOCK = 200;

    private CatalogFields $catalog;
    private Names $names;

    /** Language of the channel, when it is not the main one. */
    private ?string $locale;

    /** @var array<int, array<int, string>> Product => variant, or 0 for all of them => price in this channel. */
    private array $prices = [];

    /** @var array<string, array<string, string>> Owner => field => path. */
    private array $paths = ['product' => [], 'variant' => []];

    /** @param list<array{field: string, path: string}>|null $given Instead of the fields of the channel */
    public function __construct(private readonly array $channel, ?array $given = null)
    {
        $this->catalog = new CatalogFields();
        $this->locale = Translations::locale();
        $fields = $this->catalog->all();
        $this->names = new Names((int) $channel['id']);
        foreach (model(PriceModel::class, false)->where('channel_id', $channel['id'])->findAll() as $row) {
            $this->prices[(int) $row['product_id']][(int) $row['variant_id']] = $row['price'];
        }
        foreach ($given ?? model(FieldModel::class, false)->where('channel_id', $channel['id'])->orderBy('id')->findAll() as $row) {
            if (isset($fields[$row['field']])) {
                [$owner, $name] = explode('.', $row['field'], 2);
                $this->paths[$owner][$name] = $row['path'];
            }
        }
        if ($this->paths['product'] === [] && $this->paths['variant'] === []) {
            throw new ChannelException(lang('Channels.needs_fields'));
        }
    }

    /**
     * @param list<int>|null $ids Only these products, whatever their status; without them, all the active ones
     *
     * @return list<array> One per product, or one per variant when the channel has no list of variants.
     */
    public function items(?array $ids = null): array
    {
        $items = [];
        $last = 0;
        $tree = model(CategoryModel::class, false)->tree();
        do {
            $found = model(ProductModel::class, false)->where('id >', $last);
            $found = $ids === null ? $found->where('status', 'active') : $found->whereIn('id', $ids);
            $rows = $found->orderBy('id')->findAll(self::BLOCK);
            $products = $this->catalog->products->full($rows);
            $variants = $this->variants(array_column($rows, 'id'));
            $codes = $this->codes(ProductCodeModel::class, 'product_id', array_column($rows, 'id'));
            $wanted = isset($this->paths['product']['photo']) || isset($this->paths['product']['photos']);
            $photos = $wanted ? Photos::of(array_map(intval(...), array_column($rows, 'id'))) : [];
            foreach ($products as $product) {
                $last = (int) $product['id'];
                $groups = [...explode(',', $product['groups']), ...$tree[$product['category_id']]['groups'] ?? []];
                $links = array_map(Photos::url(...), $photos[$last] ?? []);
                $product['photo'] = $links[0] ?? '';
                $product['photos'] = implode(',', $links);
                $product['code'] = $codes[$last] ?? null;
                array_push($items, ...$this->product($product, $variants[$last] ?? [], $groups));
            }
        } while (count($rows) === self::BLOCK);
        if ($items === []) {
            throw new ChannelException(lang('Channels.nothing_active'));
        }

        return $items;
    }

    /** @return list<array> */
    private function product(array $product, array $variants, array $groups): array
    {
        $base = [];
        $own = $this->prices[(int) $product['id']] ?? [];
        $normal = $product['price'];
        $product['price'] = $own[0] ?? $normal;
        $this->fill($base, 'product', $product, $groups);
        if ($this->paths['variant'] === [] || $variants === []) {
            return [$base];
        }
        $nested = (string) $this->channel['variant_path'];
        $items = [];
        foreach ($variants as $variant) {
            // Without a channel, only its own price: sent back, the one of the product would become its own.
            $variant['price'] = $own[(int) $variant['id']] ?? $own[0] ?? $variant['price'] ?? ((int) $this->channel['id'] === 0 ? null : $normal);
            $item = $nested === '' ? $base : [];
            $this->fill($item, 'variant', $variant, $groups);
            $items[] = $item;
        }
        if ($nested === '') {
            return $items;
        }
        $names = explode('/', $nested);
        $list = [array_pop($names) => $items];
        foreach (array_reverse($names) as $name) {
            $list = [$name => $list];
        }

        return [array_replace_recursive($base, $list)];
    }

    private function fill(array &$item, string $owner, array $row, array $groups): void
    {
        foreach ($this->paths[$owner] as $name => $path) {
            $key = "{$owner}.{$name}";
            $field = $this->catalog->all()[$key];
            $value = (string) ($row[$name] ?? '');
            if ($this->locale !== null && !empty($field['translate'])) {
                // Without a translation, the text of the main language is better than nothing.
                $value = (string) ($row["{$name}_{$this->locale}"] ?? $value);
            }
            // A value left from a group that the product no longer has.
            if ($value === '' || (isset($field['groups']) && array_intersect($field['groups'], $groups) === [])) {
                continue;
            }
            $value = match (true) {
                $name === 'category_id', !empty($field['choice']) => $this->names->sent($key, $value, $field['options']),
                // The steps of the company go with their name.
                $name === 'status' => (string) (ctype_digit($value) ? $field['options'][$value] ?? '' : $value),
                isset($field['options']) => $value,
                default => Rules::text($field, $value),
            };
            Feed::put($item, $path, $value);
        }
    }

    /** @return array<int, list<array>> By product. */
    private function variants(array $products): array
    {
        if ($products === [] || $this->paths['variant'] === []) {
            return [];
        }
        $rows = model(VariantModel::class, false)->whereIn('product_id', $products)->orderBy('id')->findAll();
        $codes = $this->codes(VariantCodeModel::class, 'variant_id', array_column($rows, 'id'));
        $variants = [];
        foreach ($this->catalog->variants->full($rows) as $row) {
            $variants[$row['product_id']][] = $row + ['code' => $codes[$row['id']] ?? null];
        }

        return $variants;
    }

    private function codes(string $model, string $column, array $ids): array
    {
        $rows = $ids === []
            ? []
            : model($model, false)->where('channel_id', $this->channel['id'])->whereIn($column, $ids)->findAll();

        return array_column($rows, 'code', $column);
    }
}
