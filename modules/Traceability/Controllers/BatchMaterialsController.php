<?php

namespace Modules\Traceability\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Traceability\Models\BatchMaterialModel;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\MaterialModel;

class BatchMaterialsController extends PartsController
{
    protected const MODULE = 'traceability';
    protected const AREA = 'batch_materials';
    protected const PATH = 'materials';
    protected const PARENT_AREA = 'batches';
    protected const PARENT_COLUMN = 'batch_id';
    protected const PARENT_MODEL = BatchModel::class;
    protected const MODEL = BatchMaterialModel::class;
    protected const LABEL = 'supplier_batch';

    protected function fields(): array
    {
        return [
            'material_id' => [
                'type' => 'select',
                'model' => MaterialModel::class,
                'options' => $this->choices(MaterialModel::class, 'name'),
                'required' => true,
                'list' => true,
            ],
            'supplier_batch' => ['max' => 100, 'required' => true, 'list' => true],
            'quantity' => ['max' => 15, 'decimal' => true, 'rules' => ['regex_match[/\A\d{1,11}(\.\d{1,3})?\z/]'], 'list' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $same = ['material_id' => $input['material_id'], 'supplier_batch' => $input['supplier_batch']];
        $records = model(BatchMaterialModel::class, false)->where($same + $parent);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0
            ? ['supplier_batch' => lang('Catalog.repeated', [$this->text('supplier_batch')])]
            : [];
    }
}
