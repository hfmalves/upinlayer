<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** Data that a group of products must have, by version. TenantModel limits every query to the current company. */
class SchemaModel extends TenantModel
{
    protected $table = 'passport_schemas';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'version',
        'category_id',
        'legal_source',
        'valid_from',
        'status',
        'description',
    ];
    protected $useTimestamps = true;
}
