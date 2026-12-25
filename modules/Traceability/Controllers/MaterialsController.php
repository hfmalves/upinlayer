<?php

namespace Modules\Traceability\Controllers;

use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Models\SupplierModel;
use Modules\Catalog\Rules;
use Modules\Traceability\Models\BatchMaterialModel;
use Modules\Traceability\Models\ComponentModel;
use Modules\Traceability\Models\MaterialModel;

class MaterialsController extends RecordsController
{
    protected const MODULE = 'traceability';
    protected const AREA = 'materials';
    protected const MODEL = MaterialModel::class;
    protected const USED_BY = [[ComponentModel::class, 'material_id'], [BatchMaterialModel::class, 'material_id']];

    protected function fields(): array
    {
        return [
            'code' => ['max' => 80, 'required' => true, 'unique' => true, 'list' => true],
            'name' => ['max' => 150, 'required' => true, 'list' => true],
            'type' => [
                'type' => 'select',
                'options' => $this->labels('material', ['raw', 'component', 'packaging', 'chemical', 'other']),
                'required' => true,
                'default' => 'raw',
                'list' => true,
            ],
            'supplier_id' => [
                'type' => 'select',
                'model' => SupplierModel::class,
                'options' => $this->choices(SupplierModel::class, 'legal_name'),
                'list' => true,
            ],
            'country_code' => ['type' => 'select', 'options' => Rules::countries(), 'list' => true, 'title' => $this->text('origin')],
            'recycled_percent' => ['max' => 6, 'decimal' => true, 'check' => ComponentsController::percentage(...), 'list' => true],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['active', 'archived']),
                'required' => true,
                'default' => 'active',
                'list' => true,
            ],
            'description' => ['type' => 'textarea', 'max' => 2000, 'wide' => true],
        ];
    }
}
