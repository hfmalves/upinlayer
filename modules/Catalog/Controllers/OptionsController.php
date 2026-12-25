<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\OptionModel;
use Modules\Catalog\Models\ProductValueModel;
use Modules\Catalog\Models\VariantValueModel;

/** Options of an attribute of type list. The products keep the id, so an option can change its name. */
class OptionsController extends PartsController
{
    protected const AREA = 'options';
    protected const PATH = 'options';
    protected const PARENT_AREA = 'attributes';
    protected const PARENT_COLUMN = 'attribute_id';
    protected const PARENT_MODEL = AttributeModel::class;
    protected const MODEL = OptionModel::class;
    protected const USED_BY = [[ProductValueModel::class, 'option_id'], [VariantValueModel::class, 'option_id']];

    protected function fields(): array
    {
        return [
            'name' => ['max' => 150, 'required' => true, 'list' => true, 'translate' => true],
            'position' => ['max' => 4, 'required' => true, 'rules' => ['is_natural'], 'default' => '0', 'list' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $records = model(OptionModel::class, false)->where(['name' => $input['name']] + $parent);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0 ? ['name' => lang('Catalog.repeated', [lang('Catalog.name')])] : [];
    }
}
