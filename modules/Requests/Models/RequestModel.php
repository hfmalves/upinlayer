<?php

namespace Modules\Requests\Models;

use App\Models\TenantModel;

/** Data asked to a supplier. TenantModel limits every query to the current company. */
class RequestModel extends TenantModel
{
    protected $table = 'supplier_requests';
    protected $returnType = 'array';
    protected $allowedFields = [
        'title',
        'supplier_id',
        'email',
        'locale',
        'message',
        'due_date',
        'status',
        'public_id',
        'sent_at',
        'submitted_at',
        'reminded_at',
    ];
    protected $useTimestamps = true;
}
