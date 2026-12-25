<?php

namespace Modules\Channels\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Catalog\Database\Seeds\WritesRecords;
use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\OptionModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Channels\Controllers;
use Modules\Channels\Models;

/** A supplier with XML files and a shop with an API, over the sample products of the catalogue. */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    private const CODES = 5;

    protected function company(int $id, string $slug): void
    {
        $sample = $slug === 'demo-lisboa'
            ? ['Cor', 'Verde torrado', 'Amarelo', 'Verde oliva', 'Azul petróleo', 'M-MAL', 'Knitwear', 'colour']
            : ['Capacidade', '75 cl', '750ml', '0,75 L', '500ml', 'V-TIN', 'Red wine', 'capacity'];
        [$name, $option, $received, $sent, $unknown, $code, $category, $path] = $sample;
        $attribute = model(AttributeModel::class, false)->where(['name' => $name, 'applies_to' => 'variant'])->first();
        $value = $attribute
            ? model(OptionModel::class, false)->where(['attribute_id' => $attribute['id'], 'name' => $option])->first()
            : null;
        $group = model(CategoryModel::class, false)->where('code', $code)->first();
        if (!$value || !$group) {
            // Someone changed the sample catalogue: there is nothing to connect.
            return;
        }
        $field = "variant.attribute_{$attribute['id']}";

        $supplier = $this->channel('Fornecedor XML (demonstração)', [
            'direction' => 'both',
            'connection' => 'file',
            'item_path' => 'products/product',
            'variant_path' => 'variants/variant',
            'auth' => 'none',
        ], [
            'product.code' => '@id',
            'product.sku' => 'sku',
            'product.name' => 'title',
            'product.category_id' => 'category',
            'product.hs_code' => 'hs',
            'variant.sku' => '@ref',
            'variant.gtin' => '@ean',
            'variant.weight_kg' => 'weight',
            $field => $path,
        ]);
        $target = 'o' . $value['id'];
        $this->name($supplier, $received, 'import', $target, ['option_id' => $value['id']]);
        $this->name($supplier, $sent, 'export', $target, ['option_id' => $value['id']]);
        $this->name($supplier, $sent, 'import', $target, ['option_id' => $value['id']]);
        $this->name($supplier, $category, 'import', 'c' . $group['id'], ['category_id' => $group['id']]);
        $waiting = ['channel_id' => $supplier['id'], 'direction' => 'import', 'field' => $field, 'name' => $unknown];
        if (model(Models\NameModel::class, false)->where($waiting)->countAllResults() === 0) {
            model(Models\NameModel::class, false)->insert($waiting + ['option_id' => null, 'category_id' => null]);
        }
        $this->codes($supplier, 'F-');
        $this->runs($supplier, [
            ['import', 'partial', 12, 10, 0, 2, ["#4 F-0004: {$name}: \"{$unknown}\"", "#9 F-0009: {$name}: \"{$unknown}\""]],
            ['import', 'done', 12, 0, 3, 0, []],
            ['export', 'done', 9, 0, 0, 0, []],
        ]);

        // ".example" never exists on the internet: it shows how an API is set, and never sends anything.
        $secret = service('jobs')->hasKey() ? ['auth' => 'bearer', 'secret' => 'chave-de-demonstracao'] : ['auth' => 'none'];
        $shop = $this->channel('Loja online API (demonstração)', $secret + [
            'direction' => 'export',
            'connection' => 'api_json',
            'item_path' => 'products',
            'variant_path' => 'variants',
            'export_url' => 'https://loja.example/api/products',
            'locale' => 'en',
        ], [
            'product.code' => 'id',
            'product.sku' => 'sku',
            'product.name' => 'name',
            'variant.sku' => 'sku',
            $field => "options/{$path}",
        ]);
        $this->codes($shop, 'WEB-');
        $this->prices($supplier, 0.8);
        $this->prices($shop, 1.2);
        $this->runs($shop, [['export', 'failed', 0, 0, 0, 0, ['O canal não respondeu.']]]);
    }

    private function channel(string $name, array $data, array $fields): array
    {
        $id = $this->record(Controllers\ChannelsController::class, Models\ChannelModel::class, ['name' => $name], $data + ['status' => 'active']);
        $channel = model(Models\ChannelModel::class, false)->find($id);
        foreach ($fields as $field => $path) {
            $this->record(
                Controllers\FieldsController::class,
                Models\FieldModel::class,
                ['field' => $field],
                ['path' => $path],
                ['channel_id' => $channel],
            );
        }

        return $channel;
    }

    /** @param array<string, int|string> $record Column and id of the option or category. */
    private function name(array $channel, string $name, string $direction, string $target, array $record): void
    {
        $key = ['channel_id' => $channel['id'], 'direction' => $direction];
        // An export has one name for each option, whatever it is.
        if (model(Models\NameModel::class, false)->where($key + ($direction === 'export' ? $record : ['name' => $name]))->countAllResults() > 0) {
            return;
        }
        $this->record(
            Controllers\NamesController::class,
            Models\NameModel::class,
            ['name' => $name, 'direction' => $direction],
            ['target' => $target],
            ['channel_id' => $channel],
        );
    }

    /** The first products and their variants, with the code that they have in the channel. */
    private function codes(array $channel, string $prefix): void
    {
        $owner = ['channel_id' => $channel];
        foreach (model(ProductModel::class, false)->orderBy('id')->findAll(self::CODES) as $product) {
            if (model(Models\ProductCodeModel::class, false)->where(['channel_id' => $channel['id'], 'product_id' => $product['id']])->first()) {
                continue;
            }
            $code = ['code' => $prefix . $product['sku']];
            $this->record(Controllers\ProductCodesController::class, Models\ProductCodeModel::class, $code, ['sku' => $product['sku']], $owner);
            foreach (model(VariantModel::class, false)->where('product_id', $product['id'])->findAll() as $variant) {
                $code = ['code' => $prefix . $variant['sku']];
                $this->record(Controllers\VariantCodesController::class, Models\VariantCodeModel::class, $code, ['sku' => $variant['sku']], $owner);
            }
        }
    }

    /** Own price of the first products in this channel, and of one variant. */
    private function prices(array $channel, float $factor): void
    {
        foreach (model(ProductModel::class, false)->where('price IS NOT NULL')->orderBy('id')->findAll(self::CODES) as $order => $product) {
            if (model(Models\PriceModel::class, false)->where(['channel_id' => $channel['id'], 'product_id' => $product['id']])->countAllResults() > 0) {
                continue;
            }
            $price = round((float) $product['price'] * $factor, 2);
            $variant = $order === 0 ? model(VariantModel::class, false)->where('product_id', $product['id'])->orderBy('id')->first() : null;
            foreach ($variant ? ['' => $price, $variant['id'] => $price + 1] : ['' => $price] as $id => $value) {
                $this->record(
                    Controllers\PricesController::class,
                    Models\PriceModel::class,
                    ['channel_id' => $channel['id'], 'variant_id' => $id === '' ? null : $id],
                    ['price' => $value],
                    ['product_id' => $product],
                );
            }
        }
    }

    private function runs(array $channel, array $runs): void
    {
        if (model(Models\RunModel::class, false)->where('channel_id', $channel['id'])->countAllResults() > 0) {
            return;
        }
        foreach ($runs as [$direction, $status, $total, $created, $updated, $failed, $errors]) {
            model(Models\RunModel::class, false)->insert([
                'channel_id' => $channel['id'],
                'direction' => $direction,
                'status' => $status,
                'total' => $total,
                'created' => $created,
                'updated' => $updated,
                'failed' => $failed,
                'details' => $errors === [] ? null : json_encode($errors, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
}
