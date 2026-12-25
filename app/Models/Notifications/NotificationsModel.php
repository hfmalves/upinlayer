<?php

namespace App\Models\Notifications;

use App\Models\TenantModel;

/** Notices of each user. Create them with service('notifications'). */
class NotificationsModel extends TenantModel
{
    protected $table = 'notifications';
    protected $returnType = 'array';
    protected $allowedFields = ['client_id', 'user_id', 'message', 'data', 'url', 'icon', 'read_at', 'created_at'];
    protected bool $audited = false;

    public function latest(int $userId, int $limit): array
    {
        return $this->where('user_id', $userId)->orderBy('id', 'DESC')->findAll($limit);
    }
}
