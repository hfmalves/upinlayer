<?php

namespace Modules\Api\Models;

use App\Models\TenantModel;

/** When a key was last used, which would fill the action log. */
class KeyUseModel extends TenantModel
{
    protected $table = 'api_keys';
    protected $returnType = 'array';
    protected $allowedFields = ['last_used_at'];
    protected bool $audited = false;
}
