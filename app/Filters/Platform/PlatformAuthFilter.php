<?php

namespace App\Filters\Platform;

use App\Models\Platform\PlatformAdminsModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Platform area only. A company session never opens it, and the reverse is also true. */
class PlatformAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id = (int) session('platform_admin.id');
        $admins = model(PlatformAdminsModel::class);
        $admin = $id > 0 ? $admins->where('status', 1)->find($id) : null;
        if (!$admin || !hash_equals($admins->sessionKey($admin), (string) session('platform_admin.key'))) {
            session()->remove('platform_admin');

            return redirect()->to(site_url('admin/login'));
        }
        service('audit')->actAs('platform', (int) $admin['id'], $admin['name']);
        session()->set('platform_admin', [
            'id' => (int) $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'key' => $admins->sessionKey($admin),
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
