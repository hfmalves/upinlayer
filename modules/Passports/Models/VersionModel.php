<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** What was approved. The content never changes afterwards. TenantModel limits every query to the current company. */
class VersionModel extends TenantModel
{
    protected $table = 'passport_versions';
    protected $returnType = 'array';
    protected $allowedFields = [
        'passport_id',
        'version',
        'schema_id',
        'payload',
        'checksum',
        'approved_by',
        'approved_at',
        'published_by',
        'published_at',
    ];
    protected $useTimestamps = true;
}
