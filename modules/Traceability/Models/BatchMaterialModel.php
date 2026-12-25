<?php

namespace Modules\Traceability\Models;

use App\Models\TenantModel;

/** Lots of the suppliers used in a batch. TenantModel limits every query to the current company. */
class BatchMaterialModel extends TenantModel
{
    protected $table = 'trace_batch_materials';
    protected $returnType = 'array';
    protected $allowedFields = [
        'batch_id',
        'material_id',
        'supplier_batch',
        'quantity',
    ];
    protected $useTimestamps = true;
}
