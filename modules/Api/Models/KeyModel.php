<?php

namespace Modules\Api\Models;

use App\Models\TenantModel;

class KeyModel extends TenantModel
{
    protected $table = 'api_keys';
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'access', 'costs', 'channel_id', 'status', 'expires_at', 'prefix', 'hash'];
    protected $useTimestamps = true;
}
