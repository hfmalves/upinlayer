<?php

namespace Modules\Catalog;

use App\Modules\Module as BaseModule;
use Modules\Catalog\Models\PhotoModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Models\LanguageModel;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Catalog\Services\Dashboard;

class Module extends BaseModule
{
    public function key(): string
    {
        return 'catalog';
    }

    public function name(): string
    {
        return lang('Catalog.module_name');
    }

    public function description(): string
    {
        return lang('Catalog.module_description');
    }

    public function dashboard(): ?string
    {
        return Dashboard::class;
    }

    public function setup(): array
    {
        return [
            $this->setupStep('languages', 'catalog/languages', 'catalog.languages.create', 'bi-translate', 20, LanguageModel::class),
            $this->setupStep('categories', 'catalog/categories', 'catalog.categories.create', 'bi-diagram-3', 30, CategoryModel::class),
            $this->setupStep('attributes', 'catalog/attributes', 'catalog.attributes.create', 'bi-sliders', 40, AttributeModel::class),
            $this->setupStep('products', 'catalog/products', 'catalog.products.create', 'bi-tag', 50, ProductModel::class),
            $this->setupStep('suppliers', 'catalog/suppliers', 'catalog.suppliers.create', 'bi-truck', 60, SupplierModel::class),
        ];
    }

    public function search(): array
    {
        return [
            [
                'name' => lang('Catalog.products'),
                'icon' => 'bi-tag',
                'permission' => 'catalog.products.view',
                'model' => ProductModel::class,
                'columns' => ['name', 'sku', 'model_identifier', 'rfid'],
                'url' => static fn (array $row): string => 'catalog/products/' . $row['id'],
            ],
            [
                'name' => lang('Catalog.variants'),
                'icon' => 'bi-tags',
                'permission' => 'catalog.products.view',
                'model' => VariantModel::class,
                'columns' => ['sku', 'gtin', 'rfid'],
                'url' => static fn (array $row): string => 'catalog/products/' . $row['product_id'],
            ],
            [
                'name' => lang('Catalog.suppliers'),
                'icon' => 'bi-truck',
                'permission' => 'catalog.suppliers.view',
                'model' => SupplierModel::class,
                'columns' => ['legal_name', 'code', 'tax_id', 'email'],
                'url' => static fn (array $row): string => 'catalog/suppliers?q=' . rawurlencode($row['legal_name']),
            ],
        ];
    }

    public function limits(): array
    {
        return [
            'products' => ['name' => lang('Catalog.products'), 'icon' => 'bi-tag', 'model' => ProductModel::class],
            'photos' => ['name' => lang('Catalog.photos'), 'icon' => 'bi-image', 'model' => PhotoModel::class],
            'suppliers' => ['name' => lang('Catalog.suppliers'), 'icon' => 'bi-truck', 'model' => SupplierModel::class],
        ];
    }

    public function help(): array
    {
        return [
            'products' => ['paths' => ['catalog/products'], 'permission' => 'catalog.products.view', 'icon' => 'bi-tag'],
            'organise' => ['paths' => ['catalog/categories', 'catalog/attributes', 'catalog/groups', 'catalog/statuses'], 'permission' => 'catalog.categories.view', 'icon' => 'bi-diagram-3'],
            'translations' => ['paths' => ['catalog/languages'], 'permission' => 'catalog.languages.view', 'icon' => 'bi-translate'],
            'partners' => ['paths' => ['catalog/suppliers', 'catalog/operators', 'catalog/facilities'], 'permission' => 'catalog.suppliers.view', 'icon' => 'bi-truck'],
        ];
    }

    public function position(): int
    {
        return 10;
    }

    public function icon(): string
    {
        return 'bi-tags';
    }

    /** Variants and the operators of a product follow the permissions of the products. */
    public function areas(): array
    {
        return [
            'products' => lang('Catalog.products'),
            'categories' => lang('Catalog.categories'),
            'groups' => lang('Catalog.groups'),
            'attributes' => lang('Catalog.attributes'),
            'statuses' => lang('Catalog.statuses'),
            'languages' => lang('Catalog.languages'),
            'suppliers' => lang('Catalog.suppliers'),
            'operators' => lang('Catalog.operators'),
            'facilities' => lang('Catalog.facilities'),
        ];
    }

    public function menu(): array
    {
        $icons = [
            'products' => 'bi-tag',
            'suppliers' => 'bi-truck',
            'operators' => 'bi-building',
            'facilities' => 'bi-geo-alt',
            'categories' => 'bi-diagram-3',
            'groups' => 'bi-collection',
            'attributes' => 'bi-sliders',
            'statuses' => 'bi-signpost-split',
            'languages' => 'bi-translate',
        ];
        $links = [];
        foreach ($this->areas() as $area => $label) {
            $links[] = [
                'path' => 'catalog/' . $area,
                'label' => $label,
                'permission' => "catalog.{$area}.view",
                'icon' => $icons[$area],
            ];
        }

        return $links;
    }

    public function entities(): array
    {
        return [
            'catalog_products' => lang('Catalog.products'),
            'catalog_variants' => lang('Catalog.variants'),
            'catalog_product_operators' => lang('Catalog.product_operators'),
            'catalog_suppliers' => lang('Catalog.suppliers'),
            'catalog_operators' => lang('Catalog.operators'),
            'catalog_facilities' => lang('Catalog.facilities'),
            'catalog_categories' => lang('Catalog.categories'),
            'catalog_category_groups' => lang('Catalog.category_groups'),
            'catalog_product_groups' => lang('Catalog.product_groups'),
            'catalog_photos' => lang('Catalog.photos'),
            'catalog_languages' => lang('Catalog.languages'),
            'catalog_translations' => lang('Catalog.translations'),
            'catalog_statuses' => lang('Catalog.statuses'),
            'catalog_groups' => lang('Catalog.groups'),
            'catalog_group_attributes' => lang('Catalog.group_attributes'),
            'catalog_attributes' => lang('Catalog.attributes'),
            'catalog_attribute_options' => lang('Catalog.options'),
            'catalog_product_values' => lang('Catalog.product_values'),
            'catalog_variant_values' => lang('Catalog.variant_values'),
        ];
    }
}
