<?php

namespace Modules\Channels\Services;

use App\Models\TenantModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;
use Modules\Catalog\Services\Translations;
use Modules\Channels\Models\FieldModel;
use Modules\Channels\Models\PriceModel;
use Modules\Channels\Models\ProductCodeModel;
use Modules\Channels\Models\VariantCodeModel;

/**
 * Creates and updates products with the items of a channel. Each one passes by the same checks as the forms of the
 * catalogue. What the item does not bring, or brings empty, stays as it was.
 */
final class ProductImport
{
    private const MAX_ERRORS = 100;

    private CatalogFields $catalog;
    private Names $names;

    /** Language of the channel, when it is not the main one. */
    private ?string $locale;

    /** @var array<string, array<string, string>> Owner => field => path. */
    private array $paths = ['product' => [], 'variant' => []];

    /** @var array<string, array<string, int>> Owner => SKU or code in lower case => id. */
    private array $skus = [];
    private array $codes = [];

    /** @var array<int, true> Products with a price only for this channel. */
    private array $priced = [];

    /** @var array<int, string> Items of the same product, one per variant, repeat its data. */
    private array $seen = [];
    private array $result = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => []];

    /** @param list<array{field: string, path: string}>|null $given Instead of the fields of the channel */
    public function __construct(private readonly array $channel, ?array $given = null)
    {
        $this->catalog = new CatalogFields();
        $this->locale = Translations::locale();
        $fields = $this->catalog->all();
        $this->names = new Names((int) $channel['id']);
        foreach ($given ?? model(FieldModel::class, false)->where('channel_id', $channel['id'])->findAll() as $row) {
            if (isset($fields[$row['field']]) && empty($fields[$row['field']]['export'])) {
                [$owner, $name] = explode('.', $row['field'], 2);
                $this->paths[$owner][$name] = $row['path'];
            }
        }
        if (!isset($this->paths['product']['sku']) && !isset($this->paths['product']['code'])) {
            throw new ChannelException(lang('Channels.needs_code'));
        }
        if ($this->paths['variant'] !== [] && !isset($this->paths['variant']['sku']) && !isset($this->paths['variant']['code'])) {
            throw new ChannelException(lang('Channels.needs_variant_code'));
        }
        $priced = model(PriceModel::class, false)->select('product_id')->where('channel_id', $channel['id'])->findAll();
        $this->priced = array_fill_keys(array_map(intval(...), array_column($priced, 'product_id')), true);
        $this->remember('product', ProductModel::class, ProductCodeModel::class);
        $this->remember('variant', VariantModel::class, VariantCodeModel::class);
    }

    /** @return array{total: int, created: int, updated: int, failed: int, errors: list<string>} Counted by item. */
    public function run(array $items, ?callable $progress = null): array
    {
        foreach ($items as $position => $item) {
            $this->result['total']++;
            try {
                $done = $this->product($item, $position + 1);
            } catch (DatabaseException $error) {
                // One item that the database refuses does not stop the others.
                log_message('error', '[channels] ' . $error->getMessage());
                $done = $this->fail('#' . ($position + 1), [lang('Catalog.save_error')]);
            }
            $this->result[$done]++;
            if ($progress !== null) {
                $progress($this->result);
            }
        }

        return array_diff_key($this->result, ['same' => 1]);
    }

    /** @return string created, updated, same or failed */
    private function product(array $item, int $position): string
    {
        $this->result['same'] ??= 0;
        [$data, $errors] = $this->values('product', $item);
        $name = '#' . $position . ' ' . ($data['sku'] ?? $data['code'] ?? '');
        if (($data['sku'] ?? $data['code'] ?? '') === '') {
            return $this->fail($name, [lang('Channels.without_code')]);
        }
        if ($errors !== []) {
            return $this->fail($name, $errors);
        }
        $id = $this->find('product', $data);
        $done = 'same';
        $signature = md5(serialize($data));
        if ($id === null || ($this->seen[$id] ?? '') !== $signature) {
            [$id, $done, $errors] = $this->save('product', $data, $id);
            if ($errors !== []) {
                return $this->fail($name, $errors);
            }
            $this->seen[$id] = $signature;
        }
        if ($this->paths['variant'] === []) {
            return $done;
        }
        $product = model(ProductModel::class, false)->find($id);
        $nested = (string) $this->channel['variant_path'];
        foreach ($nested === '' ? [$item] : Feed::all($item, $nested) as $variant) {
            $result = $this->variant($variant, $product);
            if (is_array($result)) {
                array_push($errors, ...$result);
            } elseif ($done === 'same') {
                $done = $result === 'same' ? 'same' : 'updated';
            }
        }

        return $errors === [] ? $done : $this->fail($name, $errors);
    }

    /** @return string|list<string> What was done, or what is wrong. */
    private function variant(array $item, array $product): string|array
    {
        [$data, $errors] = $this->values('variant', $item);
        $name = $data['sku'] ?? $data['code'] ?? '';
        if ($data === []) {
            return $errors === [] ? 'same' : $errors;
        }
        if ($name === '') {
            return [lang('Channels.without_code')];
        }
        if ($errors === []) {
            $id = $this->find('variant', $data);
            if ($id !== null && (int) model(VariantModel::class, false)->find($id)['product_id'] !== (int) $product['id']) {
                $errors = [lang('Channels.other_product')];
            } else {
                [, $done, $errors] = $this->save('variant', $data, $id, $product);
            }
        }

        return $errors === [] ? $done : array_map(static fn (string $error): string => "{$name}: {$error}", $errors);
    }

    /** @return array{0: int|null, 1: string, 2: list<string>} */
    private function save(string $owner, array $data, ?int $id, ?array $product = null): array
    {
        $code = $data['code'] ?? '';
        unset($data['code']);
        // The texts of a channel in another language are translations; new products also need them as the main text.
        $translated = [];
        foreach ($this->locale === null ? [] : $data as $name => $value) {
            if (!empty($this->catalog->all()["{$owner}.{$name}"]['translate'])) {
                $data["{$name}_{$this->locale}"] ??= $value;
                $translated[] = $name;
            }
        }
        // What comes back is the price of this channel, which is not the normal one.
        if (isset($this->priced[$product ? (int) $product['id'] : $id])) {
            unset($data['price']);
        }
        $controller = $owner === 'product' ? $this->catalog->products : $this->catalog->variants->of($product);
        $parent = $product ? ['product_id' => (int) $product['id']] : [];
        if ($id === null) {
            // New products wait as drafts until someone looks at them.
            $new = $data + ['sku' => $code] + ($product ? [] : ['status' => 'draft']);
            $saved = $controller->write($new, null, $parent);
            $done = 'created';
        } else {
            $old = $controller->dataOf(model($owner === 'product' ? ProductModel::class : VariantModel::class, false)->find($id));
            foreach ($translated as $name) {
                if (($old[$name] ?? '') !== '') {
                    unset($data[$name]);
                }
            }
            $done = $this->differs($owner, $old, $data) ? 'updated' : 'same';
            $saved = $done === 'same' ? ['id' => $id, 'errors' => []] : $controller->write($data + $old, $id, $parent);
        }
        if ($saved['errors'] !== []) {
            return [$id, 'failed', array_values($saved['errors'])];
        }
        $id = (int) $saved['id'];
        if (isset($data['sku']) || $done === 'created') {
            $this->skus[$owner][mb_strtolower($data['sku'] ?? $code)] = $id;
        }
        if ($code !== '') {
            $this->link($owner, $id, $code);
        }

        return [$id, $done, []];
    }

    private function differs(string $owner, array $old, array $data): bool
    {
        foreach ($data as $name => $value) {
            $field = $this->catalog->all()["{$owner}.{$name}"];
            $value = !empty($field['upper']) ? strtoupper($value) : $value;
            $plain = static fn (string $text): string => empty($field['decimal'])
                ? $text
                : Rules::text(['decimal' => true], str_replace(',', '.', $text));
            // An attribute that this product does not have is not saved.
            if (isset($old[$name]) && $plain($old[$name]) !== $plain($value)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0: array<string, string>, 1: list<string>} Values with our ids, and the names nobody knows yet. */
    private function values(string $owner, array $item): array
    {
        $data = $errors = [];
        foreach ($this->paths[$owner] as $name => $path) {
            $value = Feed::value($item, $path);
            if ($value === null || $value === '') {
                continue;
            }
            $key = "{$owner}.{$name}";
            $field = $this->catalog->all()[$key];
            if ($name === 'category_id' || !empty($field['choice'])) {
                $id = $this->names->received($key, $value, $field['options']);
                if ($id === null) {
                    $errors[] = lang('Channels.unknown_name', [$field['title'], $value]);
                    continue;
                }
                $value = $id;
            } elseif (isset($field['options']) && !isset($field['options'][$value])) {
                // Yes/no and status can come as the key or as the text of the user.
                $texts = array_map(mb_strtolower(...), $field['options']);
                $value = array_search(mb_strtolower($value), $texts, true);
                $value = $value === false ? '?' : (string) $value;
            }
            $data[$name] = $value;
        }

        return [$data, $errors];
    }

    private function remember(string $owner, string $records, string $codes): void
    {
        $this->skus[$owner] = $this->codes[$owner] = [];
        foreach (model($records, false)->select('id, sku')->findAll() as $row) {
            $this->skus[$owner][mb_strtolower($row['sku'])] = (int) $row['id'];
        }
        foreach (model($codes, false)->where('channel_id', $this->channel['id'])->findAll() as $row) {
            $this->codes[$owner][mb_strtolower($row['code'])] = (int) $row["{$owner}_id"];
        }
    }

    private function find(string $owner, array $data): ?int
    {
        return $this->codes[$owner][mb_strtolower($data['code'] ?? '')]
            ?? $this->skus[$owner][mb_strtolower($data['sku'] ?? $data['code'] ?? '')]
            ?? null;
    }

    /** Keeps the code of the channel, to find the same record next time. */
    private function link(string $owner, int $id, string $code): void
    {
        if (($this->codes[$owner][mb_strtolower($code)] ?? null) === $id) {
            return;
        }
        /** @var class-string<TenantModel> $model */
        $model = $owner === 'product' ? ProductCodeModel::class : VariantCodeModel::class;
        $key = ['channel_id' => (int) $this->channel['id'], "{$owner}_id" => $id];
        $old = model($model, false)->where($key)->first();
        $old
            ? model($model, false)->update($old['id'], ['code' => $code])
            : model($model, false)->insert($key + ['code' => $code]);
        $this->codes[$owner][mb_strtolower($code)] = $id;
    }

    private function fail(string $name, array $errors): string
    {
        if (count($this->result['errors']) < self::MAX_ERRORS) {
            $this->result['errors'][] = mb_substr($name . ': ' . implode(' ', array_unique($errors)), 0, 1000);
        }

        return 'failed';
    }
}
