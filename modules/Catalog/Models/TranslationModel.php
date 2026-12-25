<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Texts of the company in its other languages. TenantModel limits every query to the current company. */
class TranslationModel extends TenantModel
{
    protected $table = 'catalog_translations';
    protected $returnType = 'array';
    protected $allowedFields = [
        'owner_type',
        'owner_id',
        'field',
        'locale',
        'value',
    ];
    protected $useTimestamps = true;
}
