<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\GroupAttributeModel;
use Modules\Catalog\Models\GroupModel;

/** Chooses the attributes of one group. The ones for all products do not need a group. */
class GroupAttributesController extends PartsController
{
    protected const AREA = 'group_attributes';
    protected const PATH = 'attributes';
    protected const PARENT_AREA = 'groups';
    protected const PARENT_COLUMN = 'group_id';
    protected const PARENT_MODEL = GroupModel::class;
    protected const MODEL = GroupAttributeModel::class;
    protected const LABEL = 'attribute_id';

    protected function fields(): array
    {
        $options = [];
        foreach (model(AttributeModel::class, false)->where('all_products', 0)->orderBy('name')->findAll() as $row) {
            $options[$row['id']] = $row['name'] . ' · ' . lang('Catalog.applies_' . $row['applies_to']);
        }

        return [
            'attribute_id' => [
                'type' => 'select',
                'options' => $options,
                'required' => true,
                'list' => true,
                'note' => 'group_attributes_help',
            ],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $records = model(GroupAttributeModel::class, false)->where($input + $parent);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0
            ? ['attribute_id' => lang('Catalog.repeated', [lang('Catalog.attribute_id')])]
            : [];
    }
}
