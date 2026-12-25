<?php

/**
 * Sign-in and the plan of the company are checked automatically, except in the page of the supplier (PublicPage).
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('requests', ['namespace' => 'Modules\Requests\Controllers'], static function ($routes) {
    $can = ['filter' => 'authpermission:requests.requests.view'];
    $change = static fn (string $action): array => ['filter' => ["authpermission:requests.requests.{$action}", 'csrf']];
    $routes->get('/', 'RequestsController::index', $can);
    $routes->post('/', 'RequestsController::store', $change('create'));
    $routes->get('(:num)', 'RequestsController::show/$1', $can);
    $routes->post('(:num)', 'RequestsController::update/$1', $change('update'));
    $routes->post('(:num)/delete', 'RequestsController::delete/$1', $change('delete'));
    $routes->post('(:num)/send', 'RequestsController::send/$1', $change('update'));
    $routes->post('(:num)/dashboard', 'RequestsController::dashboard/$1', $change('update'));
    $routes->post('(:num)/close', 'RequestsController::close/$1', $change('update'));
    $routes->post('(:num)/items', 'ItemsController::storeIn/$1', $change('update'));
    $routes->post('(:num)/items/(:num)', 'ItemsController::updateIn/$1/$2', $change('update'));
    $routes->post('(:num)/items/(:num)/delete', 'ItemsController::deleteIn/$1/$2', $change('update'));
    $routes->post('(:num)/items/(:num)/(accept|return)', 'RequestsController::review/$1/$2/$3', $change('update'));
});
// The supplier has no account: the signature of the address is what opens it.
$routes->group('supplier', ['namespace' => 'Modules\Requests\Controllers'], static function ($routes) {
    $routes->get('dashboard/([a-f0-9]{32})/([a-f0-9]{64})', 'SupplierDashboardController::show/$1/$2');
    $routes->get('([a-f0-9]{32})/([a-f0-9]{64})', 'AnswersController::show/$1/$2');
    $routes->post('([a-f0-9]{32})/([a-f0-9]{64})', 'AnswersController::save/$1/$2', ['filter' => 'csrf']);
});
