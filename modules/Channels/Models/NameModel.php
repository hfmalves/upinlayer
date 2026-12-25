<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** Names that a channel uses for our options and categories. TenantModel limits every query to the current company. */
class NameModel extends TenantModel
{
    protected $table = 'channel_names';
    protected $returnType = 'array';
    protected $allowedFields = [
        'channel_id',
        'direction',
        'field',
        'name',
        'option_id',
        'category_id',
    ];
    protected $useTimestamps = true;
}
