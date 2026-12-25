<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** Selling price of a product, or of one variant, in a channel. TenantModel limits every query to the current company. */
class PriceModel extends TenantModel
{
    protected $table = 'channel_prices';
    protected $returnType = 'array';
    protected $allowedFields = [
        'channel_id',
        'product_id',
        'variant_id',
        'price',
    ];
    protected $useTimestamps = true;
}
