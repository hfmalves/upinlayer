<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\OperatorModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\ProductOperatorModel;

/** Who makes, imports or sells a product. The same operator can have several roles. */
class ProductOperatorsController extends PartsController
{
    protected const AREA = 'product_operators';
    protected const PARENT_AREA = 'products';
    protected const PARENT_COLUMN = 'product_id';
    protected const PARENT_MODEL = ProductModel::class;
    protected const PATH = 'operators';
    protected const MODEL = ProductOperatorModel::class;
    protected const LABEL = 'operator_id';

    protected function fields(): array
    {
        return [
            'operator_id' => [
                'type' => 'select',
                'model' => OperatorModel::class,
                'options' => $this->choices(OperatorModel::class, 'legal_name'),
                'required' => true,
                'list' => true,
            ],
            'role_type' => [
                'type' => 'select',
                'options' => $this->labels('role', ['manufacturer', 'importer', 'responsible_operator', 'distributor', 'brand']),
                'required' => true,
                'list' => true,
            ],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $records = model(ProductOperatorModel::class, false)->where($input + $parent);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0 ? ['role_type' => lang('Catalog.repeated_role')] : [];
    }
}
