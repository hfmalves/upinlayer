<?php

namespace Modules\Channels\Models;

use App\Models\TenantModel;

/** What the system writes in a channel each time it imports alone, which would fill the action log. */
class ScheduleModel extends TenantModel
{
    protected $table = 'channels';
    protected $returnType = 'array';
    protected $allowedFields = ['next_import_at', 'import_warned'];
    protected bool $audited = false;
}
