<?php

namespace Modules\Channels\Services;

use Modules\Catalog\Controllers\ProductsController;
use Modules\Catalog\Controllers\VariantsController;
use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\OptionModel;

/** What a channel can fill in or receive: the fields of products and variants, with the attributes of the company. */
final class CatalogFields
{
    public readonly ProductsController $products;
    public readonly VariantsController $variants;
    private ?array $described = null;

    public function __construct()
    {
        $this->products = new ProductsController();
        $this->variants = new VariantsController();
        foreach ([$this->products, $this->variants] as $controller) {
            $controller->initController(service('request'), service('response'), service('logger'));
        }
    }

    /** @return array<string, array<string, mixed>> Fields by key, such as "product.sku" or "variant.attribute_5". */
    public function all(): array
    {
        if ($this->described !== null) {
            return $this->described;
        }
        $this->described = [];
        foreach (['product' => $this->products, 'variant' => $this->variants] as $owner => $controller) {
            $fields = ['code' => ['title' => lang('Channels.code')]] + $controller->describe();
            unset($fields['groups']);
            if ($owner === 'product') {
                // Only to send: the photos are added in the page of the product.
                $fields['photo'] = ['title' => lang('Channels.main_photo'), 'export' => true];
                $fields['photos'] = ['title' => lang('Channels.all_photos'), 'export' => true];
            }
            foreach ($fields as $name => $field) {
                $this->described["{$owner}.{$name}"] = $field;
            }
        }

        return $this->described;
    }

    /** @return array<string, string> */
    public function titles(): array
    {
        $titles = [];
        foreach ($this->all() as $key => $field) {
            $titles[$key] = lang('Catalog.applies_' . strstr($key, '.', true)) . ' · ' . $field['title'];
        }

        return $titles;
    }

    /**
     * Everything that can have another name in a channel.
     *
     * @return array<string, array{field: string, column: string, id: int, title: string}> By "o{option}" or "c{category}"
     */
    public function targets(): array
    {
        $targets = [];
        $attributes = array_column(model(AttributeModel::class, false)->where('type', 'list')->orderBy('name')->findAll(), null, 'id');
        $options = [];
        foreach ($attributes === [] ? [] : model(OptionModel::class, false)->orderBy('name')->findAll() as $option) {
            $options[$option['attribute_id']][] = $option;
        }
        foreach ($attributes as $id => $attribute) {
            foreach ($options[$id] ?? [] as $option) {
                $targets['o' . $option['id']] = [
                    'field' => "{$attribute['applies_to']}.attribute_{$id}",
                    'column' => 'option_id',
                    'id' => (int) $option['id'],
                    'title' => "{$attribute['name']} · {$option['name']}",
                ];
            }
        }
        foreach (model(CategoryModel::class, false)->tree() as $id => $category) {
            $targets['c' . $id] = [
                'field' => 'product.category_id',
                'column' => 'category_id',
                'id' => (int) $id,
                'title' => lang('Catalog.category_id') . " · {$category['path']}",
            ];
        }

        return $targets;
    }
}
