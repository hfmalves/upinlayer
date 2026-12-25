<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** Passport of a product, a batch or one piece. TenantModel limits every query to the current company. */
class PassportModel extends TenantModel
{
    protected $table = 'passports';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'product_id',
        'batch_id',
        'item_id',
        'granularity',
        'subject',
        'uid',
        'upi',
        'status',
        'current_version',
        'submitted_by',
        'note',
    ];
    protected $useTimestamps = true;
}
