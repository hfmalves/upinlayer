<?php

namespace App\Models\Settings\Emails;

use App\Models\TenantModel;

class SettingsEmailSignaturesModel extends TenantModel
{
    protected $table = 'settings_email_signatures';
    protected $returnType = 'array';
    protected $allowedFields = ['client_id', 'locale', 'signature_html'];
    protected $useTimestamps = true;
}
