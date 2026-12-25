<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** TenantModel limits every query to the current company. */
class SupplierModel extends TenantModel
{
    protected $table = 'catalog_suppliers';
    protected $returnType = 'array';
    protected $allowedFields = [
        'code',
        'legal_name',
        'tax_id',
        'country_code',
        'gln',
        'eori',
        'contact_name',
        'email',
        'phone',
        'address',
        'status',
    ];
    protected $useTimestamps = true;
}
