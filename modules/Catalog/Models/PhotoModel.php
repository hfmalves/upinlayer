<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** Photos of a product; the first one is the main. TenantModel limits every query to the current company. */
class PhotoModel extends TenantModel
{
    protected $table = 'catalog_photos';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'file_id',
        'file_uuid',
        'position',
    ];
    protected $useTimestamps = true;
}
