<?php

/**
 * Sign-in and the plan of the company are checked automatically for every controller of the module.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('evidence/documents', ['namespace' => 'Modules\Evidence\Controllers'], static function ($routes) {
    $can = ['filter' => 'authpermission:evidence.documents.view'];
    $change = static fn (string $permission): array => ['filter' => ["authpermission:evidence.{$permission}", 'csrf']];
    $routes->get('/', 'DocumentsController::index', $can);
    $routes->post('/', 'DocumentsController::store', $change('documents.create'));
    $routes->get('(:num)', 'DocumentsController::show/$1', $can);
    $routes->post('(:num)', 'DocumentsController::update/$1', $change('documents.update'));
    $routes->post('(:num)/delete', 'DocumentsController::delete/$1', $change('documents.delete'));
    $routes->post('(:num)/file', 'DocumentsController::file/$1', $change('documents.update'));
    $routes->post('(:num)/(approve|reject)', 'DocumentsController::review/$1/$2', $change('approvals.update'));
    $routes->post('(:num)/links', 'LinksController::storeIn/$1', $change('documents.update'));
    $routes->post('(:num)/links/(:num)', 'LinksController::updateIn/$1/$2', $change('documents.update'));
    $routes->post('(:num)/links/(:num)/delete', 'LinksController::deleteIn/$1/$2', $change('documents.update'));
});
