<?php

namespace Modules\Evidence\Models;

use App\Models\TenantModel;

/** What each document proves. TenantModel limits every query to the current company. */
class LinkModel extends TenantModel
{
    protected $table = 'evidence_links';
    protected $returnType = 'array';
    protected $allowedFields = [
        'document_id',
        'target_type',
        'target_id',
        'field',
    ];
    protected $useTimestamps = true;
}
