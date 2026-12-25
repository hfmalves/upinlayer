<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** History of imports and exports; it is already a log. TenantModel limits every query to the current company. */
class RunModel extends TenantModel
{
    protected $table = 'channel_runs';
    protected $returnType = 'array';
    protected $allowedFields = [
        'channel_id',
        'direction',
        'status',
        'total',
        'created',
        'updated',
        'failed',
        'details',
    ];
    protected $useTimestamps = true;
    protected bool $audited = false;
}
