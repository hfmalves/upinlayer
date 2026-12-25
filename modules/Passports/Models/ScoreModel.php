<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** Last readiness of each product; it is calculated, so it is not in the action log. TenantModel limits every query to the current company. */
class ScoreModel extends TenantModel
{
    protected $table = 'passport_scores';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'schema_id',
        'score',
        'blocking',
        'warnings',
    ];
    protected $useTimestamps = true;
    protected bool $audited = false;
}
