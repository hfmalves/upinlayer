<?php

namespace Modules\Traceability\Models;

use App\Models\TenantModel;

/** Raw materials and components bought or made. TenantModel limits every query to the current company. */
class MaterialModel extends TenantModel
{
    protected $table = 'trace_materials';
    protected $returnType = 'array';
    protected $allowedFields = [
        'code',
        'name',
        'type',
        'supplier_id',
        'country_code',
        'recycled_percent',
        'description',
        'status',
    ];
    protected $useTimestamps = true;
}
