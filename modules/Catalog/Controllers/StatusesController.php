<?php

namespace Modules\Catalog\Controllers;

use App\Models\TenantModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\StatusModel;

/** The process of the products. Each step has the name the company wants and says if the product can be exported. */
class StatusesController extends RecordsController
{
    protected const AREA = 'statuses';
    protected const MODEL = StatusModel::class;
    protected const USED_BY = [[ProductModel::class, 'status_id']];

    protected function fields(): array
    {
        return [
            'name' => ['max' => 100, 'required' => true, 'unique' => true, 'list' => true, 'translate' => true],
            'stage' => [
                'type' => 'select',
                'options' => $this->labels('stage', ['draft', 'active', 'archived']),
                'required' => true,
                'default' => 'draft',
                'list' => true,
                'note' => 'stage_help',
            ],
            'color' => [
                'type' => 'select',
                'options' => $this->labels('color', ['secondary', 'primary', 'success', 'warning', 'danger', 'info']),
                'required' => true,
                'default' => 'secondary',
                'list' => true,
            ],
            'position' => ['max' => 4, 'required' => true, 'rules' => ['is_natural'], 'default' => '0', 'list' => true],
        ];
    }

    protected function sort(TenantModel $records): void
    {
        $records->orderBy('position')->orderBy('name');
    }

    /** The products of this step follow what it means now. */
    protected function saveSeparate(int $id, array $input): void
    {
        $products = model(ProductModel::class, false)->select('id')->where(['status_id' => $id, 'status !=' => $input['stage']])->findAll();
        foreach ($products as $product) {
            model(ProductModel::class, false)->update($product['id'], ['status' => $input['stage']]);
        }
    }
}
