<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** What was sent to the registry of passports, and its answer. TenantModel limits every query to the current company. */
class SubmissionModel extends TenantModel
{
    protected $table = 'registry_submissions';
    protected $returnType = 'array';
    protected $allowedFields = [
        'passport_id',
        'version',
        'operation',
        'status',
        'registry',
        'idempotency_key',
        'checksum',
        'correlation_id',
        'reference',
        'receipt',
        'error',
        'attempts',
        'answered_at',
    ];
    protected $useTimestamps = true;
}
