<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** TenantModel limits every query to the current company. */
class OperatorModel extends TenantModel
{
    protected $table = 'catalog_operators';
    protected $returnType = 'array';
    protected $allowedFields = [
        'supplier_id',
        'legal_name',
        'tax_id',
        'country_code',
        'gln',
        'eori',
        'contact_email',
        'contact_uri',
        'address',
    ];
    protected $useTimestamps = true;
}
