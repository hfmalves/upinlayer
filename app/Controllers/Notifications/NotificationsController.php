<?php

namespace App\Controllers\Notifications;

use App\Controllers\BaseController;

class NotificationsController extends BaseController
{
    private const MAX = 100;

    /**
     * Saves which notices were read. It runs behind the page, so it does not change the form token.
     * The AJAX header, which another site cannot send, protects it instead.
     */
    public function update()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        $userId = (int) (auth_user()['id'] ?? 0);
        $input = json_decode((string) $this->request->getBody(), true);
        $input = is_array($input) ? $input : [];
        if (($input['all'] ?? false) === true) {
            service('notifications')->mark($userId, null, true);
        } else {
            service('notifications')->mark($userId, $this->ids($input['read'] ?? []), true);
            service('notifications')->mark($userId, $this->ids($input['unread'] ?? []), false);
        }

        return $this->response->setHeader('Cache-Control', 'private, no-store')->setJSON(['success' => true]);
    }

    private function ids(mixed $values): array
    {
        $values = is_array($values) ? array_filter($values, 'is_int') : [];

        return array_slice(array_values($values), 0, self::MAX);
    }
}
