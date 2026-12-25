<?php

namespace App\Filters\Security\Token;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use App\Models\Users\UsersTokensModel;

class AuthTokenFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');

        if (!$header || !str_starts_with($header, 'Bearer ')) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'error' => 'Token inválido',
                ]);
        }

        $raw = trim(str_replace('Bearer', '', $header));
        $hashed = hash('sha256', $raw);

        $token = (new UsersTokensModel())->where('token', $hashed)->where('revoked', 0)->first();

        if (!$token) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'error' => 'Token inválido',
                ]);
        }

        if ($token['expires_at'] && strtotime($token['expires_at']) < time()) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'error' => 'Token expirado',
                ]);
        }

        return $request;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
