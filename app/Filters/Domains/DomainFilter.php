<?php

namespace App\Filters\Domains;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\App;
use Config\Domains;

/** Runs on every request. In the address of a company, only that company can be used. */
class DomainFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $domains = service('domains');
        $host = $domains->requestHost();
        if ($host === null || $host === $domains->platformHost() || url_is('domains/allowed')) {
            return null;
        }
        $company = $domains->current();
        if ($company === null) {
            if ($this->looksLikeCompany($host, $domains->base())) {
                throw PageNotFoundException::forPageNotFound();
            }

            return service('response')->redirect(config(App::class)->baseURL);
        }
        // The platform area answers only in its own address.
        if (url_is('admin') || url_is('admin/*')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $signedIn = session('auth.user.client_id');
        if ($signedIn !== null && (int) $signedIn !== $company['client_id']) {
            session()->remove(['auth', 'permissions', 'support']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /** A mistyped subdomain must not end up in the sign-in of the platform. */
    private function looksLikeCompany(string $host, string $base): bool
    {
        return $base !== '' &&
            str_ends_with($host, '.' . $base) &&
            !in_array(substr($host, 0, -strlen('.' . $base)), config(Domains::class)->reserved, true);
    }
}
