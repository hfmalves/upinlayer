<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** A supplier, shop or marketplace. TenantModel limits every query to the current company. */
class ChannelModel extends TenantModel
{
    protected $table = 'channels';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'direction',
        'connection',
        'status',
        'item_path',
        'variant_path',
        'import_url',
        'export_url',
        'auth',
        'auth_name',
        'secret',
        'locale',
        'erp',
        'db_host',
        'db_name',
        'db_view',
        'db_user',
        'db_password',
        'schedule',
        'schedule_hour',
        'schedule_day',
        'next_import_at',
        'import_warned',
    ];
    protected $useTimestamps = true;
}
