<?php

namespace Modules\Traceability\Models;

use App\Models\TenantModel;

/** Composition of a product, by part. TenantModel limits every query to the current company. */
class ComponentModel extends TenantModel
{
    protected $table = 'trace_components';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'material_id',
        'part',
        'percentage',
    ];
    protected $useTimestamps = true;
}
