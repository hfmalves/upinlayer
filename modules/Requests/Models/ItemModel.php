<?php

namespace Modules\Requests\Models;

use App\Models\TenantModel;

/** One question to the supplier, with its answer. TenantModel limits every query to the current company. */
class ItemModel extends TenantModel
{
    protected $table = 'supplier_request_items';
    protected $returnType = 'array';
    protected $allowedFields = [
        'request_id',
        'question',
        'product_id',
        'field',
        'needs_document',
        'answer',
        'file_uuid',
        'file_name',
        'expires_at',
        'status',
        'note',
    ];
    protected $useTimestamps = true;
}
