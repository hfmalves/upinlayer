<?php

namespace Modules\Traceability\Models;

use App\Models\TenantModel;

/** One physical piece. TenantModel limits every query to the current company. */
class ItemModel extends TenantModel
{
    protected $table = 'trace_items';
    protected $returnType = 'array';
    protected $allowedFields = [
        'batch_id',
        'variant_id',
        'serial',
        'rfid',
        'status',
    ];
    protected $useTimestamps = true;
}
