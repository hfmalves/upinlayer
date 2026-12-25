<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\ProductValueModel;
use Modules\Catalog\Models\VariantValueModel;

/** Each company decides what describes its products. */
class AttributesController extends RecordsController
{
    protected const AREA = 'attributes';
    protected const MODEL = AttributeModel::class;
    protected const PARTS = [OptionsController::class];
    protected const USED_BY = [[ProductValueModel::class, 'attribute_id'], [VariantValueModel::class, 'attribute_id']];

    protected function parts(array $row): array
    {
        return $row['type'] === 'list' ? static::PARTS : [];
    }

    protected function fields(): array
    {
        return [
            'name' => ['max' => 100, 'required' => true, 'list' => true, 'translate' => true],
            'applies_to' => [
                'type' => 'select',
                'options' => $this->labels('applies', ['product', 'variant']),
                'required' => true,
                'default' => 'variant',
                'list' => true,
            ],
            'type' => [
                'type' => 'select',
                'options' => $this->labels('type', ['text', 'number', 'list', 'yes_no', 'date']),
                'required' => true,
                'default' => 'text',
                'list' => true,
            ],
            'unit' => ['max' => 20, 'list' => true],
            'all_products' => [
                'type' => 'select',
                'options' => ['1' => lang('Catalog.yes'), '0' => lang('Catalog.no')],
                'required' => true,
                'default' => '1',
                'list' => true,
                'note' => 'all_products_help',
            ],
            'is_required' => [
                'type' => 'select',
                'options' => ['0' => lang('Catalog.no'), '1' => lang('Catalog.yes')],
                'required' => true,
                'default' => '0',
                'list' => true,
            ],
            'position' => ['max' => 4, 'required' => true, 'rules' => ['is_natural'], 'default' => '0', 'list' => true],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['active', 'archived']),
                'required' => true,
                'default' => 'active',
                'list' => true,
            ],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $records = model(AttributeModel::class, false)->where(['name' => $input['name'], 'applies_to' => $input['applies_to']]);
        if ($id !== null) {
            $records->where('id !=', $id);
        }
        if ($records->countAllResults() > 0) {
            return ['name' => lang('Catalog.repeated', [lang('Catalog.name')])];
        }

        return $id === null ? [] : $this->keepsValues($input, $id);
    }

    /** What is already filled in has to stay valid. @return array<string, string> */
    private function keepsValues(array $input, int $id): array
    {
        $old = model(AttributeModel::class, false)->find($id);
        $model = $old['applies_to'] === 'product' ? ProductValueModel::class : VariantValueModel::class;
        $used = model($model, false)->where('attribute_id', $id)->countAllResults() > 0;
        if ($used && ($old['type'] !== $input['type'] || $old['applies_to'] !== $input['applies_to'])) {
            return ['type' => lang('Catalog.attribute_fixed')];
        }

        return [];
    }
}
