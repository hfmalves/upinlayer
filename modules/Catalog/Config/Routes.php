<?php

/**
 * Sign-in and the plan of the company are checked automatically for every controller of the module.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('catalog', ['namespace' => 'Modules\Catalog\Controllers'], static function ($routes) {
    $can = static fn (string $permission): array => ['filter' => "authpermission:catalog.{$permission}"];
    $change = static fn (string $permission): array => ['filter' => ["authpermission:catalog.{$permission}", 'csrf']];
    foreach (['products', 'categories', 'groups', 'attributes', 'statuses', 'languages', 'suppliers', 'operators', 'facilities'] as $area) {
        $controller = ucfirst($area) . 'Controller';
        $routes->get($area, $controller . '::index', $can($area . '.view'));
        $routes->post($area, $controller . '::store', $change($area . '.create'));
        $routes->post($area . '/(:num)', $controller . '::update/$1', $change($area . '.update'));
        $routes->post($area . '/(:num)/delete', $controller . '::delete/$1', $change($area . '.delete'));
    }
    $routes->get('products/photo/([a-f0-9-]{36})', 'PhotosController::show/$1', $can('products.view'));
    $routes->post('products/(:num)/photos', 'PhotosController::store/$1', $change('products.update'));
    $routes->post('products/(:num)/photos/(:num)/(first|delete)', 'PhotosController::$3/$1/$2', $change('products.update'));
    // What belongs to another record is changed by who can edit it.
    $parts = [
        'products' => ['variants' => 'VariantsController', 'operators' => 'ProductOperatorsController'],
        'groups' => ['attributes' => 'GroupAttributesController'],
        'attributes' => ['options' => 'OptionsController'],
    ];
    foreach ($parts as $area => $controllers) {
        $routes->get($area . '/(:num)', ucfirst($area) . 'Controller::show/$1', $can($area . '.view'));
        foreach ($controllers as $path => $controller) {
            $url = "{$area}/(:num)/{$path}";
            $routes->post($url, $controller . '::storeIn/$1', $change($area . '.update'));
            $routes->post($url . '/(:num)', $controller . '::updateIn/$1/$2', $change($area . '.update'));
            $routes->post($url . '/(:num)/delete', $controller . '::deleteIn/$1/$2', $change($area . '.update'));
        }
    }
});
// For shops and for the page of the passport, without an account.
$routes->get('photo/([a-f0-9-]{36})', '\Modules\Catalog\Controllers\PublicPhotoController::show/$1');
