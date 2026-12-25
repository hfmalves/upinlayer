<?php

namespace Modules\Traceability\Controllers;

use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Models\FacilityModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;

class BatchesController extends RecordsController
{
    protected const MODULE = 'traceability';
    protected const AREA = 'batches';
    protected const MODEL = BatchModel::class;
    protected const LABEL = 'code';
    protected const PARTS = [BatchMaterialsController::class];
    protected const USED_BY = [[ItemModel::class, 'batch_id']];

    protected function fields(): array
    {
        return [
            'code' => ['max' => 100, 'required' => true, 'unique' => true, 'list' => true],
            'product_id' => [
                'type' => 'select',
                'model' => ProductModel::class,
                'options' => $this->choices(ProductModel::class, 'name'),
                'required' => true,
                'list' => true,
            ],
            'facility_id' => [
                'type' => 'select',
                'model' => FacilityModel::class,
                'options' => $this->choices(FacilityModel::class, 'name'),
                'list' => true,
            ],
            'produced_at' => ['type' => 'date', 'rules' => ['valid_date[Y-m-d]'], 'list' => true],
            'quantity' => ['max' => 15, 'decimal' => true, 'rules' => ['regex_match[/\A\d{1,11}(\.\d{1,3})?\z/]'], 'list' => true],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['open', 'closed', 'recalled']),
                'required' => true,
                'default' => 'open',
                'list' => true,
            ],
            'description' => ['type' => 'textarea', 'max' => 2000, 'wide' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $errors = parent::repeated($input, $id, $parent);
        $old = $id === null ? null : model(BatchModel::class, false)->find($id);
        // The pieces have variants of the product.
        if ($old && (string) $old['product_id'] !== $input['product_id']
            && model(ItemModel::class, false)->where('batch_id', $id)->countAllResults() > 0) {
            $errors['product_id'] = $this->text('batch_fixed');
        }

        return $errors;
    }

    protected function more(array $row): string
    {
        return view('Modules\Traceability\Views\batch', [
            'batch' => $row,
            'items' => model(ItemModel::class, false)->where('batch_id', $row['id'])->countAllResults(),
            'variants' => ItemsController::variants((int) $row['product_id']),
            'can' => auth_can('traceability.batches.update'),
        ], ['saveData' => false]);
    }
}
