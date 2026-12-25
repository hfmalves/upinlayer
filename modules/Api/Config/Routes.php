<?php

/**
 * api/v1 is for other systems: they have no session, only a key, which ApiController checks in every request. The rest
 * are pages of the application, with sign-in.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('api', ['namespace' => 'Modules\Api\Controllers'], static function ($routes) {
    $routes->get('v1/products', 'ApiController::products');
    $routes->post('v1/products', 'ApiController::save');
    // A code can have a slash or a dot.
    $routes->get('v1/products/(.+)', 'ApiController::product/$1');
    $routes->get('v1/fields', 'ApiController::fields');
    $routes->get('v1/passports', 'ApiController::passports');
    $routes->match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], 'v1', 'ApiController::missing');
    $routes->match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], 'v1/(:any)', 'ApiController::missing');

    $can = ['filter' => 'authpermission:api.keys.view'];
    $change = static fn (string $action): array => ['filter' => ["authpermission:api.keys.{$action}", 'csrf']];
    $routes->get('docs', 'DocsController::index', $can);
    $routes->get('keys', 'KeysController::index', $can);
    $routes->post('keys', 'KeysController::store', $change('create'));
    $routes->post('keys/(:num)', 'KeysController::update/$1', $change('update'));
    $routes->post('keys/(:num)/delete', 'KeysController::delete/$1', $change('delete'));
});
