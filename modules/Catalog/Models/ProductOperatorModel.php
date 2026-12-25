<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** TenantModel limits every query to the current company. */
class ProductOperatorModel extends TenantModel
{
    protected $table = 'catalog_product_operators';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'operator_id',
        'role_type',
    ];
    protected $useTimestamps = true;
}
