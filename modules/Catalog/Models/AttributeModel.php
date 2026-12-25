<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Characteristics that each company creates for its products and variants: colour, size, area... */
class AttributeModel extends TenantModel
{
    protected $table = 'catalog_attributes';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'applies_to',
        'type',
        'unit',
        'all_products',
        'is_required',
        'position',
        'status',
    ];
    protected $useTimestamps = true;
}
