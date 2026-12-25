<?php

/**
 * Sign-in and the plan of the company are checked automatically for every controller of the module.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('channels', ['namespace' => 'Modules\Channels\Controllers'], static function ($routes) {
    $can = ['filter' => 'authpermission:channels.channels.view'];
    $change = static fn (string $action): array => ['filter' => ["authpermission:channels.channels.{$action}", 'csrf']];
    $routes->get('/', 'ChannelsController::index', $can);
    $routes->post('/', 'ChannelsController::store', $change('create'));
    $routes->get('(:num)', 'ChannelsController::show/$1', $can);
    $routes->post('(:num)', 'ChannelsController::update/$1', $change('update'));
    $routes->post('(:num)/delete', 'ChannelsController::delete/$1', $change('delete'));
    // They also need the permissions of the products, checked in the controller.
    $routes->post('(:num)/import', 'TransfersController::import/$1', $change('update'));
    $routes->post('(:num)/export', 'TransfersController::export/$1', $change('update'));
    $routes->get('(:num)/database', 'DatabaseController::show/$1', ['filter' => 'authpermission:channels.channels.update']);
    $routes->post('(:num)/database/view', 'DatabaseController::view/$1', $change('update'));
    $routes->post('(:num)/database/fields', 'DatabaseController::fields/$1', $change('update'));
    // Prices are in the page of the product, so they follow its permission.
    $prices = ['filter' => ['authpermission:catalog.products.update', 'csrf']];
    $routes->post('products/(:num)/prices', 'PricesController::storeIn/$1', $prices);
    $routes->post('products/(:num)/prices/(:num)', 'PricesController::updateIn/$1/$2', $prices);
    $routes->post('products/(:num)/prices/(:num)/delete', 'PricesController::deleteIn/$1/$2', $prices);
    $parts = [
        'fields' => 'FieldsController',
        'names' => 'NamesController',
        'products' => 'ProductCodesController',
        'variants' => 'VariantCodesController',
    ];
    foreach ($parts as $path => $controller) {
        if ($path !== 'fields') {
            $routes->get("(:num)/{$path}", $controller . '::indexIn/$1', $can);
        }
        $routes->post("(:num)/{$path}", $controller . '::storeIn/$1', $change('update'));
        $routes->post("(:num)/{$path}/(:num)", $controller . '::updateIn/$1/$2', $change('update'));
        $routes->post("(:num)/{$path}/(:num)/delete", $controller . '::deleteIn/$1/$2', $change('update'));
    }
});
