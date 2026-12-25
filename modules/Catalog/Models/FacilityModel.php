<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** TenantModel limits every query to the current company. */
class FacilityModel extends TenantModel
{
    protected $table = 'catalog_facilities';
    protected $returnType = 'array';
    protected $allowedFields = [
        'operator_id',
        'name',
        'identifier_scheme',
        'facility_identifier',
        'country_code',
        'process_type',
        'address',
    ];
    protected $useTimestamps = true;
}
