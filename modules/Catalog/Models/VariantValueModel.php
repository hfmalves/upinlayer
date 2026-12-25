<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** What one variant has in each attribute of the company. TenantModel limits every query to the current company. */
class VariantValueModel extends TenantModel
{
    protected $table = 'catalog_variant_values';
    protected $returnType = 'array';
    protected $allowedFields = [
        'variant_id',
        'attribute_id',
        'option_id',
        'value',
    ];
    protected $useTimestamps = true;
}
