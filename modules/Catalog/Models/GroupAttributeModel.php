<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Attributes of each group. TenantModel limits every query to the current company. */
class GroupAttributeModel extends TenantModel
{
    protected $table = 'catalog_group_attributes';
    protected $returnType = 'array';
    protected $allowedFields = [
        'group_id',
        'attribute_id',
    ];
    protected $useTimestamps = true;
}
