<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** TenantModel limits every query to the current company. */
class VariantModel extends TenantModel
{
    protected $table = 'catalog_variants';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'sku',
        'gtin',
        'rfid',
        'weight_kg',
        'cost_price',
        'price',
    ];
    protected $useTimestamps = true;
}
