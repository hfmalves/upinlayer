<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** One choice of an attribute of type list. TenantModel limits every query to the current company. */
class OptionModel extends TenantModel
{
    protected $table = 'catalog_attribute_options';
    protected $returnType = 'array';
    protected $allowedFields = [
        'attribute_id',
        'name',
        'position',
    ];
    protected $useTimestamps = true;
}
