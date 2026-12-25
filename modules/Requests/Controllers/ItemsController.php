<?php

namespace Modules\Requests\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Catalog\Models\ProductModel;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Services\Questions;

/** What is asked to the supplier. With a product and a field, the answer goes straight there when accepted. */
class ItemsController extends PartsController
{
    protected const MODULE = 'requests';
    protected const AREA = 'items';
    protected const PATH = 'items';
    protected const PARENT_AREA = 'requests';
    protected const PARENT_COLUMN = 'request_id';
    protected const PARENT_MODEL = RequestModel::class;
    protected const MODEL = ItemModel::class;
    protected const LABEL = 'question';

    private ?array $titles = null;

    protected function parentPath(): string
    {
        return 'requests';
    }

    protected function fields(): array
    {
        return [
            'question' => ['max' => 255, 'required' => true, 'wide' => true, 'list' => true, 'note' => 'question_help'],
            'product_id' => [
                'type' => 'select',
                'model' => ProductModel::class,
                'options' => $this->choices(ProductModel::class, 'name'),
                'list' => true,
            ],
            'field' => ['type' => 'select', 'options' => $this->titles ??= (new Questions())->titles(), 'list' => true, 'note' => 'field_help'],
            'needs_document' => [
                'type' => 'select',
                'options' => ['0' => lang('Catalog.no'), '1' => lang('Catalog.yes')],
                'required' => true,
                'default' => '0',
                'list' => true,
            ],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('item', ['pending', 'answered', 'accepted', 'returned']),
                'readonly' => true,
                'list' => true,
            ],
        ];
    }

    protected function compare(array $input): array
    {
        return $input['field'] !== '' && $input['product_id'] === '' ? ['product_id' => $this->text('needs_product')] : [];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        $old = $id === null ? null : model(ItemModel::class, false)->find($id);
        // Another field means another type of answer.
        $same = $old && (string) $old['field'] === (string) $row['field'] && (string) $old['product_id'] === (string) $row['product_id'];

        return $row + ($same ? [] : ['status' => 'pending', 'answer' => null]);
    }
}
