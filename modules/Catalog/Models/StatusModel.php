<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Steps of the products of a company: prototype, purchasing, sales, out of stock... TenantModel limits every query to the current company. */
class StatusModel extends TenantModel
{
    protected $table = 'catalog_statuses';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'stage',
        'color',
        'position',
    ];
    protected $useTimestamps = true;
}
