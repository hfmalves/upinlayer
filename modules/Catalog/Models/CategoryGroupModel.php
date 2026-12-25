<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Groups of attributes of one category. TenantModel limits every query to the current company. */
class CategoryGroupModel extends TenantModel
{
    protected $table = 'catalog_category_groups';
    protected $returnType = 'array';
    protected $allowedFields = [
        'category_id',
        'group_id',
    ];
    protected $useTimestamps = true;
}
