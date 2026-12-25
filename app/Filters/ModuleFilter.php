<?php

namespace App\Filters;

use App\Filters\Auth\AuthFilter;
use App\Modules\PublicPage;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Runs on every request. The controllers of a module always need a signed-in user of a company whose plan
 * includes it, even when its routes forget to ask for that.
 */
class ModuleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $controller = service('router')->controllerName();
        if (!is_string($controller) || !str_starts_with(ltrim($controller, '\\'), 'Modules\\')) {
            return null;
        }
        if (is_subclass_of(ltrim($controller, '\\'), PublicPage::class)) {
            return null;
        }
        $response = (new AuthFilter())->before($request);
        if ($response !== null) {
            return $response;
        }
        $module = service('modules')->ofClass($controller);
        if ($module === null || !service('modules')->isEnabled($module->key())) {
            throw PageNotFoundException::forPageNotFound();
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
