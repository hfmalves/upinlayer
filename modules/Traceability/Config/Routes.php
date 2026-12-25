<?php

/**
 * Sign-in and the plan of the company are checked automatically for every controller of the module.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('traceability', ['namespace' => 'Modules\Traceability\Controllers'], static function ($routes) {
    $can = static fn (string $permission): array => ['filter' => "authpermission:traceability.{$permission}"];
    $change = static fn (string $permission): array => ['filter' => ["authpermission:traceability.{$permission}", 'csrf']];
    foreach (['materials', 'batches'] as $area) {
        $controller = ucfirst($area) . 'Controller';
        $routes->get($area, $controller . '::index', $can($area . '.view'));
        $routes->post($area, $controller . '::store', $change($area . '.create'));
        $routes->post($area . '/(:num)', $controller . '::update/$1', $change($area . '.update'));
        $routes->post($area . '/(:num)/delete', $controller . '::delete/$1', $change($area . '.delete'));
    }
    $routes->get('batches/(:num)', 'BatchesController::show/$1', $can('batches.view'));
    $routes->get('batches/(:num)/items', 'ItemsController::indexIn/$1', $can('batches.view'));
    $routes->post('batches/(:num)/generate', 'ItemsController::generate/$1', $change('batches.update'));
    $parts = [
        'products/(:num)/components' => ['ComponentsController', 'materials.update'],
        'batches/(:num)/materials' => ['BatchMaterialsController', 'batches.update'],
        'batches/(:num)/items' => ['ItemsController', 'batches.update'],
    ];
    foreach ($parts as $url => [$controller, $permission]) {
        $routes->post($url, $controller . '::storeIn/$1', $change($permission));
        $routes->post($url . '/(:num)', $controller . '::updateIn/$1/$2', $change($permission));
        $routes->post($url . '/(:num)/delete', $controller . '::deleteIn/$1/$2', $change($permission));
    }
});
