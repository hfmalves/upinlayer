<?php

namespace App\Filters\Auth;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthPermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('auth.logged_in')) {
            return redirect()->to('/auth/login');
        }

        // This filter runs before the one that refreshes the session, so the change counts already on this request.
        service('roles')->refreshSession((int) session('auth.user.id'));

        foreach ((array) $arguments as $requiredPermission) {
            if (!auth_can((string) $requiredPermission)) {
                return redirect()->to('/dashboard')->with('error', lang('Admin/UserAdmin.ui.no_area_access'));
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
