<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\CategoryGroupModel;
use Modules\Catalog\Models\GroupModel;
use Modules\Catalog\Models\ProductGroupModel;

class GroupsController extends RecordsController
{
    protected const AREA = 'groups';
    protected const MODEL = GroupModel::class;
    protected const PARTS = [GroupAttributesController::class];
    protected const USED_BY = [[ProductGroupModel::class, 'group_id'], [CategoryGroupModel::class, 'group_id']];

    protected function fields(): array
    {
        return [
            'name' => ['max' => 150, 'required' => true, 'unique' => true, 'list' => true, 'translate' => true],
            'description' => ['type' => 'textarea', 'max' => 1000, 'wide' => true, 'list' => true, 'translate' => true],
        ];
    }
}
