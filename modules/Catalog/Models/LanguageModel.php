<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Languages in which a company writes its products. TenantModel limits every query to the current company. */
class LanguageModel extends TenantModel
{
    protected $table = 'catalog_languages';
    protected $returnType = 'array';
    protected $allowedFields = [
        'locale',
        'is_main',
    ];
    protected $useTimestamps = true;
}
