<?php

namespace App\Models\Legal;

use App\Models\TenantModel;

class LegalAcceptancesModel extends TenantModel
{
    protected $table = 'legal_acceptances';
    protected $returnType = 'array';
    protected $allowedFields = ['client_id', 'type', 'version', 'locale', 'checksum', 'user_id', 'user_name', 'ip_address'];
    protected $useTimestamps = true;
    protected $updatedField = '';
}
