<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Sets of attributes made by each company, to give to its categories and products. */
class GroupModel extends TenantModel
{
    protected $table = 'catalog_groups';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'description',
    ];
    protected $useTimestamps = true;
}
