<?php

namespace App\Filters\Auth;

use App\Services\Plans\PlanStatus;
use App\Services\Platform\SupportAccess;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     * By default it should not return anything during
     * normal execution. However, when an abnormal state
     * is found, it should return an instance of
     * CodeIgniter\HTTP\Response. If it does, script
     * execution will end and that Response will be
     * sent back to the client, allowing for error pages,
     * redirects, etc.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return RequestInterface|ResponseInterface|string|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('auth.logged_in')) {
            return redirect()->to('/auth/login');
        }
        $support = new SupportAccess();
        if ($support->isOpen() && !$support->isAllowed()) {
            return $this->endSupport($support, $request);
        }

        $users = model(\App\Models\Users\UsersModel::class);
        $user = $users
            ->select('id, client_id, name, email, status, blocked_until')
            ->where('client_id', (int) session('auth.user.client_id'))
            ->where('deleted_at', null)
            ->find((int) session('auth.user.id'));
        if (
            !$user ||
            $users->accessError($user) !== null ||
            !model(\App\Models\Users\UsersTokensModel::class)->sessionIsOpen((int) $user['id'], session('auth.token')) ||
            ($user['blocked_until'] !== null && $user['blocked_until'] > date('Y-m-d H:i:s'))
        ) {
            if ($support->isOpen()) {
                return $this->endSupport($support, $request);
            }
            session()->remove(['auth', 'permissions']);

            return $request->isAJAX()
                ? service('response')
                    ->setStatusCode(401)
                    ->setJSON(['success' => false, 'message' => lang('Admin/UserAdmin.ui.save_error')])
                : redirect()->to('/auth/login');
        }
        // Apply group/permission changes to already signed-in users on their next request.
        $auth = session('auth');
        $auth['user']['name'] = $user['name'];
        $auth['user']['email'] = $user['email'];
        session()->set('auth', $auth);
        service('roles')->refreshSession((int) $user['id']);

        return $this->refuseChanges($request, (int) $user['client_id']);
    }

    /** The time ran out, or the administrator or the owner can no longer sign in. */
    private function endSupport(SupportAccess $support, RequestInterface $request): ResponseInterface
    {
        $clientId = $support->end();
        $message = lang('Support.expired');

        return $request->isAJAX()
            ? service('response')
                ->setStatusCode(401)
                ->setJSON(['success' => false, 'message' => $message])
            : redirect()
                ->to(site_url('admin/companies/' . $clientId))
                ->with('error', $message);
    }

    /** After the plan and its extra days end, the company can still see everything but not change it. */
    private function refuseChanges(RequestInterface $request, int $clientId): ?ResponseInterface
    {
        if (in_array(strtoupper($request->getMethod()), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return null;
        }
        // Support only looks, so nothing is ever done in the name of the owner.
        if ((new SupportAccess())->isOpen()) {
            return $this->refuse($request, lang('Support.only_reading'));
        }
        if (array_filter(config(\Config\Plans::class)->allowedInReadOnly, static fn (string $path): bool => url_is($path))) {
            return null;
        }
        $company = model(\App\Models\Clients\ClientsModel::class)->find($clientId);
        if (!$company || !PlanStatus::of($company)->isReadOnly()) {
            return null;
        }

        return $this->refuse($request, lang('Plan.change_refused'));
    }

    private function refuse(RequestInterface $request, string $message): ResponseInterface
    {
        if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'json')) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => $message,
                    'error' => $message,
                    'csrfName' => csrf_token(),
                    'csrfToken' => csrf_hash(),
                ]);
        }

        return redirect()->back()->with('error', $message);
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return ResponseInterface|void
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
