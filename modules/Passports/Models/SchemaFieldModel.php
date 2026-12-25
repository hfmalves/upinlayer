<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** One field asked by a schema. TenantModel limits every query to the current company. */
class SchemaFieldModel extends TenantModel
{
    protected $table = 'passport_schema_fields';
    protected $returnType = 'array';
    protected $allowedFields = [
        'schema_id',
        'field',
        'level',
        'needs_evidence',
        'access',
        'position',
    ];
    protected $useTimestamps = true;
}
