<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Models\VariantValueModel;
use Modules\Catalog\Rules;

class VariantsController extends PartsController
{
    use HasAttributes;

    protected const APPLIES_TO = 'variant';
    protected const VALUES = VariantValueModel::class;
    protected const OWNER = 'variant_id';
    protected const AREA = 'variants';
    protected const PARENT_AREA = 'products';
    protected const PARENT_COLUMN = 'product_id';
    protected const PARENT_MODEL = ProductModel::class;
    protected const PATH = 'variants';
    protected const MODEL = VariantModel::class;
    protected const LABEL = 'sku';

    protected function fields(): array
    {
        return [
            'sku' => ['max' => 100, 'required' => true, 'unique' => true, 'list' => true],
            'gtin' => ['max' => 14, 'unique' => true, 'check' => Rules::gtin(...), 'list' => true],
            'rfid' => Rules::RFID + ['list' => true],
            'weight_kg' => ['max' => 13, 'decimal' => true, 'rules' => ['regex_match[/\A\d{1,6}(\.\d{1,6})?\z/]'], 'list' => true],
            ...$this->attributes(),
        ];
    }

    protected function prepare(array $owner): void
    {
        $this->onlyGroups(model(ProductModel::class, false)->groups($owner));
    }

    protected function saveSeparate(int $id, array $input): void
    {
        $this->saveAttributes($id, $input);
    }

    protected function table(array $rows): array
    {
        return parent::table($this->withAttributes($rows));
    }
}
