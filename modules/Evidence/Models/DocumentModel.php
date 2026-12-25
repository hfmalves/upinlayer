<?php

namespace Modules\Evidence\Models;

use App\Models\TenantModel;

/** Certificates, declarations and other proofs. TenantModel limits every query to the current company. */
class DocumentModel extends TenantModel
{
    protected $table = 'evidence_documents';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'type',
        'number',
        'issuer',
        'supplier_id',
        'issued_at',
        'expires_at',
        'description',
        'status',
        'file_uuid',
        'file_name',
        'reviewed_by',
        'reviewed_at',
        'notice',
    ];
    protected $useTimestamps = true;
}
