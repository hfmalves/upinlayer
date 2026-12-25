<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** Where each field of ours is in the file of the channel. TenantModel limits every query to the current company. */
class FieldModel extends TenantModel
{
    protected $table = 'channel_fields';
    protected $returnType = 'array';
    protected $allowedFields = [
        'channel_id',
        'field',
        'path',
    ];
    protected $useTimestamps = true;
}
