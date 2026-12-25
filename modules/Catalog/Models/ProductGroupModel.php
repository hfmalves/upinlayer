<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Groups of attributes of one product. TenantModel limits every query to the current company. */
class ProductGroupModel extends TenantModel
{
    protected $table = 'catalog_product_groups';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'group_id',
    ];
    protected $useTimestamps = true;
}
