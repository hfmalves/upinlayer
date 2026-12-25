<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** Code of each variant in the channel. TenantModel limits every query to the current company. */
class VariantCodeModel extends TenantModel
{
    protected $table = 'channel_variants';
    protected $returnType = 'array';
    protected $allowedFields = [
        'channel_id',
        'variant_id',
        'code',
    ];
    protected $useTimestamps = true;
}
