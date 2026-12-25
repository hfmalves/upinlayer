<?php

namespace Modules\Traceability\Models;

use App\Models\TenantModel;

/** Production of one product, in one place and time. TenantModel limits every query to the current company. */
class BatchModel extends TenantModel
{
    protected $table = 'trace_batches';
    protected $returnType = 'array';
    protected $allowedFields = [
        'code',
        'product_id',
        'facility_id',
        'produced_at',
        'quantity',
        'status',
        'description',
    ];
    protected $useTimestamps = true;
}
