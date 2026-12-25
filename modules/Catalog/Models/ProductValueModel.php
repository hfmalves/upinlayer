<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** What one product has in each attribute of the company. TenantModel limits every query to the current company. */
class ProductValueModel extends TenantModel
{
    protected $table = 'catalog_product_values';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'attribute_id',
        'option_id',
        'value',
    ];
    protected $useTimestamps = true;
}
