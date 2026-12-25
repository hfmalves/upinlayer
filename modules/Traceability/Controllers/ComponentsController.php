<?php

namespace Modules\Traceability\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Catalog\Models\ProductModel;
use Modules\Traceability\Models\ComponentModel;
use Modules\Traceability\Models\MaterialModel;

/** Composition of a product. Each part, such as the main fabric or the lining, adds up to 100%. */
class ComponentsController extends PartsController
{
    protected const MODULE = 'traceability';
    protected const AREA = 'components';
    protected const PATH = 'components';
    protected const PARENT_COLUMN = 'product_id';
    protected const PARENT_MODEL = ProductModel::class;
    protected const MODEL = ComponentModel::class;
    protected const LABEL = 'part';

    protected function parentPath(): string
    {
        return 'traceability/products';
    }

    protected function ownerPage(int $parent): string
    {
        return 'catalog/products/' . $parent;
    }

    protected function permission(): string
    {
        return 'traceability.materials.update';
    }

    public static function percentage(string $value): bool
    {
        return preg_match('/\A\d{1,3}(\.\d{1,2})?\z/', $value) === 1 && (float) $value <= 100;
    }

    protected function fields(): array
    {
        return [
            'part' => ['max' => 100, 'required' => true, 'list' => true, 'note' => 'part_help'],
            'material_id' => [
                'type' => 'select',
                'model' => MaterialModel::class,
                'options' => $this->choices(MaterialModel::class, 'name'),
                'required' => true,
                'list' => true,
            ],
            'percentage' => ['max' => 6, 'required' => true, 'decimal' => true, 'check' => self::percentage(...), 'list' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $rows = model(ComponentModel::class, false)->where(['part' => $input['part']] + $parent)->findAll();
        $total = (float) $input['percentage'];
        foreach ($rows as $row) {
            if ((int) $row['id'] === $id) {
                continue;
            }
            if ((string) $row['material_id'] === $input['material_id']) {
                return ['material_id' => lang('Catalog.repeated', [$this->text('material_id')])];
            }
            $total += (float) $row['percentage'];
        }

        return round($total, 2) > 100 ? ['percentage' => $this->text('over_100', [round($total, 2)])] : [];
    }
}
