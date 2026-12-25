<?php

/**
 * Sign-in and the plan of the company are checked automatically, except in the controllers marked as PublicPage.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('passports', ['namespace' => 'Modules\Passports\Controllers'], static function ($routes) {
    $can = static fn (string $permission): array => ['filter' => "authpermission:passports.{$permission}"];
    $change = static fn (string $permission): array => ['filter' => ["authpermission:passports.{$permission}", 'csrf']];

    $routes->get('readiness', 'ReadinessController::index', $can('readiness.view'));
    $routes->post('readiness/refresh', 'ReadinessController::refresh', $change('readiness.update'));
    $routes->get('readiness/(:num)', 'ReadinessController::show/$1', $can('readiness.view'));
    $routes->post('readiness/(:num)/request', 'ReadinessController::request/$1', $change('readiness.update'));

    $routes->get('passports', 'PassportsController::index', $can('passports.view'));
    $routes->post('passports', 'PassportsController::store', $change('passports.create'));
    $routes->get('passports/(:num)', 'PassportsController::show/$1', $can('passports.view'));
    $routes->post('passports/(:num)', 'PassportsController::update/$1', $change('passports.update'));
    $routes->post('passports/(:num)/delete', 'PassportsController::delete/$1', $change('passports.delete'));
    $routes->post('passports/(:num)/submit', 'PassportsController::submit/$1', $change('passports.update'));
    $routes->post('passports/(:num)/(approve|reject|publish|withdraw)', 'PassportsController::decide/$1/$2', $change('approvals.update'));
    $routes->post('passports/(:num)/registry/(:num)', 'PassportsController::resend/$1/$2', $change('approvals.update'));
    $routes->get('passports/(:num)/qr.(svg|png)', 'PassportsController::qr/$1/$2', $can('passports.view'));

    $routes->get('labels', 'LabelsController::index', $can('labels.view'));
    $routes->post('labels', 'LabelsController::store', $change('labels.create'));
    $routes->post('labels/(:num)', 'LabelsController::update/$1', $change('labels.update'));
    $routes->post('labels/(:num)/delete', 'LabelsController::delete/$1', $change('labels.delete'));
    $routes->get('labels/print', 'LabelsController::choose', $can('passports.view'));
    $routes->get('labels/sheet', 'LabelsController::print', $can('passports.view'));

    $routes->get('schemas', 'SchemasController::index', $can('schemas.view'));
    $routes->post('schemas', 'SchemasController::store', $change('schemas.create'));
    $routes->get('schemas/(:num)', 'SchemasController::show/$1', $can('schemas.view'));
    $routes->post('schemas/(:num)', 'SchemasController::update/$1', $change('schemas.update'));
    $routes->post('schemas/(:num)/delete', 'SchemasController::delete/$1', $change('schemas.delete'));
    $routes->post('schemas/(:num)/activate', 'SchemasController::activate/$1', $change('schemas.update'));
    $routes->post('schemas/(:num)/version', 'SchemasController::version/$1', $change('schemas.create'));
    $routes->post('schemas/(:num)/fields', 'SchemaFieldsController::storeIn/$1', $change('schemas.update'));
    $routes->post('schemas/(:num)/fields/(:num)', 'SchemaFieldsController::updateIn/$1/$2', $change('schemas.update'));
    $routes->post('schemas/(:num)/fields/(:num)/delete', 'SchemaFieldsController::deleteIn/$1/$2', $change('schemas.update'));
});
// Whoever reads the code of a product has no account.
$routes->group('p', ['namespace' => 'Modules\Passports\Controllers'], static function ($routes) {
    $routes->get('([A-Za-z0-9]{22})', 'PublicPassportController::show/$1');
    $routes->get('([A-Za-z0-9]{22})/v/(:num)', 'PublicPassportController::show/$1/$2');
});
