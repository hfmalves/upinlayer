<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** Code of each product in the channel. TenantModel limits every query to the current company. */
class ProductCodeModel extends TenantModel
{
    protected $table = 'channel_products';
    protected $returnType = 'array';
    protected $allowedFields = [
        'channel_id',
        'product_id',
        'code',
    ];
    protected $useTimestamps = true;
}
