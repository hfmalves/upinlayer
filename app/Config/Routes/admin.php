<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('language/(:segment)', static function (string $locale) {
    $supported = config(\Config\App::class)->supportedLocales;

    if (in_array($locale, $supported, true)) {
        session()->set('locale', $locale);
    }

    return redirect()->back();
});

$routes->group('', ['namespace' => 'App\Controllers\Auth', 'filter' => 'authguest'], function ($routes) {
    $routes->group('auth', function ($routes) {
        $routes->get('login', 'AuthController::login');
        $routes->post('login', 'AuthController::authenticate', ['filter' => 'csrf']);
        $routes->get('forgot-password', 'AuthController::forgotPassword');
        $routes->post('forgot-password', 'AuthController::sendResetLink', ['filter' => 'csrf']);
        $routes->get('2-step-code', 'AuthController::twostepCode');
        $routes->post('2-step-code', 'AuthController::verifyCode', ['filter' => 'csrf']);
        $routes->get('reset-password', 'AuthController::resetPassword');
        $routes->post('reset-password', 'AuthController::updatePassword', ['filter' => 'csrf']);
    });
});
$routes->group('', ['namespace' => 'App\Controllers\Dashboard', 'filter' => 'auth'], function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');
});

$routes->get('help', '\App\Controllers\Help\HelpController::index', ['filter' => 'auth']);
$routes->get('search', '\App\Controllers\Search\SearchController::index', ['filter' => 'auth']);
$routes->group('setup', ['namespace' => 'App\Controllers\Setup'], static function ($routes) {
    $can = 'authpermission:settings.company.update';
    $routes->get('/', 'SetupController::index', ['filter' => ['auth', $can]]);
    $routes->post('skip', 'SetupController::skip', ['filter' => ['auth', $can, 'csrf']]);
    $routes->post('hide', 'SetupController::hide', ['filter' => ['auth', $can, 'csrf']]);
});

$routes->group('settings', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', '\App\Controllers\Settings\SettingsController::index');
    $routes->group('company', ['namespace' => 'App\Controllers\Settings\Company'], function ($routes) {
        $routes->get('/', 'CompanyController::index', ['filter' => 'authpermission:settings.company.view']);
        $routes->get('plan', 'CompanyController::plan', ['filter' => 'authpermission:settings.company.view']);
        $routes->post('plan/upgrade', 'CompanyController::upgradePlan', [
            'filter' => ['authpermission:settings.company.update', 'csrf'],
        ]);
        $routes->post('plan/cancel', 'CompanyController::cancelPlanRequest', [
            'filter' => ['authpermission:settings.company.update', 'csrf'],
        ]);
        $routes->get('billing/(:num)/(:segment)', 'BillingHistoryController::download/$1/$2', [
            'filter' => 'authpermission:settings.company.view',
        ]);
        $routes->post('update', 'CompanyController::update', [
            'filter' => ['authpermission:settings.company.update', 'csrf'],
        ]);
    });
    $routes->get('audit', '\App\Controllers\Settings\Audit\AuditController::index', [
        'filter' => 'authpermission:settings.audit.view',
    ]);
    $routes->group('emails', ['namespace' => 'App\Controllers\Settings\Emails'], function ($routes) {
        $routes->get('', 'EmailsController::index', ['filter' => 'authpermission:settings.emails.view']);
        $routes->post('update', 'EmailsController::update', [
            'filter' => ['authpermission:settings.emails.update', 'csrf'],
        ]);
        $routes->get('templates/(:segment)/(:segment)', 'EmailsController::template/$1/$2', [
            'filter' => 'authpermission:settings.emails.view',
        ]);
        $routes->post('templates/(:segment)/(:segment)', 'EmailsController::saveTemplate/$1/$2', [
            'filter' => ['authpermission:settings.emails.update', 'csrf'],
        ]);
        $routes->post('templates/(:num)', 'EmailsController::updateTemplate/$1', [
            'filter' => ['authpermission:settings.emails.update', 'csrf'],
        ]);
    });
    $routes->group('users', ['namespace' => 'App\Controllers\Settings\Users'], function ($routes) {
        $routes->get('/', 'UsersController::index', ['filter' => 'authpermission:settings.users.view']);
        $routes->get('data', 'UsersController::data', ['filter' => 'authpermission:settings.users.view']);
        $routes->get('new', 'UsersController::create', ['filter' => 'authpermission:settings.users.create']);
        $routes->get('(:num)/edit', 'UsersController::edit/$1', ['filter' => 'authpermission:settings.users.view']);
        $routes->get('(:num)/data', 'UsersController::detail/$1', ['filter' => 'authpermission:settings.users.view']);
        $routes->post('create', 'UsersController::store', [
            'filter' => ['authpermission:settings.users.create', 'csrf'],
        ]);
        $routes->post('(:num)/update', 'UsersController::update/$1', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
        $routes->post('(:num)/group', 'UsersController::updateGroup/$1', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
        $routes->post('(:num)/invite', 'UsersController::invite/$1', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
        $routes->post('(:num)/password', 'UsersController::setPassword/$1', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
        $routes->post('(:num)/permissions', 'UsersController::saveOverrides/$1', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
        $routes->post('group', 'UsersController::updateGroup', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
        $routes->post('overrides', 'UsersController::saveOverrides', [
            'filter' => ['authpermission:settings.users.update', 'csrf'],
        ]);
    });
    $routes->group('permissions', ['namespace' => 'App\Controllers\Settings\Permissions'], function ($routes) {
        $routes->get('/', 'PermissionGroupsController::index', [
            'filter' => 'authpermission:settings.permissions.view',
        ]);
        $routes->get('groups/(:num)', 'PermissionGroupsController::show/$1', [
            'filter' => 'authpermission:settings.permissions.view',
        ]);
        $routes->post('groups', 'PermissionGroupsController::store', [
            'filter' => ['authpermission:settings.permissions.create', 'csrf'],
        ]);
        $routes->post('groups/(:num)/update', 'PermissionGroupsController::update/$1', [
            'filter' => ['authpermission:settings.permissions.update', 'csrf'],
        ]);
        $routes->post('groups/(:num)/delete', 'PermissionGroupsController::delete/$1', [
            'filter' => ['authpermission:settings.permissions.delete', 'csrf'],
        ]);
        $routes->post('groups/(:num)/rules', 'PermissionGroupsController::saveRules/$1', [
            'filter' => ['authpermission:settings.permissions.update', 'csrf'],
        ]);
    });
});
$routes->post('notifications', '\App\Controllers\Notifications\NotificationsController::update', ['filter' => 'auth']);
$routes->group('account', ['namespace' => 'App\Controllers\Account', 'filter' => 'auth'], static function ($routes) {
    $write = ['filter' => ['auth', 'csrf']];
    $routes->get('/', 'AccountController::profile');
    $routes->post('/', 'AccountController::saveProfile', $write);
    $routes->post('password', 'AccountController::savePassword', $write);
    $routes->post('two-factor/code', 'AccountController::sendTwoFactorCode', $write);
    $routes->post('two-factor/on', 'AccountController::enableTwoFactor', $write);
    $routes->post('two-factor/off', 'AccountController::disableTwoFactor', $write);
});
$routes->get('files/(:segment)', '\App\Controllers\Files\FilesController::download/$1', ['filter' => 'auth']);
$routes->get('legal/(terms|privacy|dpa)', '\App\Controllers\Legal\LegalController::show/$1');
$routes->post('legal/(terms|privacy|dpa)/accept', '\App\Controllers\Legal\LegalController::accept/$1', ['filter' => ['auth', 'csrf']]);
$routes->get('domains/allowed', '\App\Controllers\Platform\DomainsController::allowed');
$routes->get('logout', 'Auth\AuthController::logout');

// Platform area: manages the companies and has its own accounts and session.
$routes->group('admin', ['namespace' => 'App\Controllers\Platform'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::authenticate', ['filter' => 'csrf']);
    $routes->get('code', 'AuthController::code');
    $routes->post('code', 'AuthController::verifyCode', ['filter' => 'csrf']);
    $routes->get('invite', 'InviteController::index');
    $routes->post('invite', 'InviteController::save', ['filter' => 'csrf']);
    $routes->group('', ['filter' => 'platformauth'], static function ($routes) {
        $write = ['filter' => ['platformauth', 'csrf']];
        $routes->get('/', 'CompaniesController::index');
        $routes->post('logout', 'AuthController::logout', $write);
        $routes->get('admins', 'AdminsController::index');
        $routes->post('admins', 'AdminsController::store', $write);
        $routes->post('admins/(:num)/status', 'AdminsController::status/$1', $write);
        $routes->post('admins/(:num)/invite', 'AdminsController::invite/$1', $write);
        $routes->get('account', 'AccountController::index');
        $routes->post('account', 'AccountController::save', $write);
        $routes->post('account/password', 'AccountController::savePassword', $write);
        $routes->post('companies', 'CompaniesController::store', $write);
        $routes->get('audit', 'AuditController::index');
        $routes->get('backups', 'BackupsController::index');
        $routes->post('backups', 'BackupsController::store', $write);
        $routes->post('backups/([a-z0-9.\-]+)', 'BackupsController::download/$1', $write);
        $routes->get('legal', 'LegalController::index');
        $routes->get('legal/(terms|privacy|dpa)', 'LegalController::index/$1');
        $routes->post('legal/(terms|privacy|dpa)', 'LegalController::save/$1', $write);
        $routes->get('jobs', 'JobsController::index');
        $routes->post('jobs/(:num)/retry', 'JobsController::retry/$1', $write);
        $routes->post('jobs/(:num)/discard', 'JobsController::discard/$1', $write);
        $routes->get('plans', 'PlansController::index');
        $routes->post('plans', 'PlansController::update', $write);
        $routes->get('plans/(:num)', 'PlansController::edit/$1');
        $routes->post('plans/(:num)', 'PlansController::save/$1', $write);
        $routes->get('plan-requests', 'PlanRequestsController::index');
        $routes->post('plan-requests/(:num)/approve', 'PlanRequestsController::approve/$1', $write);
        $routes->post('plan-requests/(:num)/refuse', 'PlanRequestsController::refuseRequest/$1', $write);
        $routes->get('companies/(:num)', 'CompaniesController::show/$1');
        $routes->post('companies/(:num)/update', 'CompaniesController::update/$1', $write);
        $routes->post('companies/(:num)/status', 'CompaniesController::status/$1', $write);
        $routes->post('companies/(:num)/support', 'SupportController::store/$1', $write);
        $routes->post('companies/(:num)/export', 'CompaniesController::export/$1', $write);
        $routes->post('companies/(:num)/delete', 'CompaniesController::delete/$1', $write);
        $routes->post('companies/(:num)/domains', 'DomainsController::store/$1', $write);
        $routes->post('companies/(:num)/domains/(:num)/verify', 'DomainsController::verify/$1/$2', $write);
        $routes->post('companies/(:num)/domains/(:num)/primary', 'DomainsController::primary/$1/$2', $write);
        $routes->post('companies/(:num)/domains/(:num)/delete', 'DomainsController::delete/$1/$2', $write);
        $routes->get('companies/(:num)/billing', 'BillingController::index/$1');
        $routes->get('companies/(:num)/billing/new', 'BillingController::create/$1');
        $routes->get('companies/(:num)/billing/(:num)', 'BillingController::edit/$1/$2');
        $routes->get('companies/(:num)/billing/(:num)/(:segment)', 'BillingController::download/$1/$2/$3');
        $routes->post('companies/(:num)/billing', 'BillingController::store/$1', $write);
        $routes->post('companies/(:num)/billing/(:num)', 'BillingController::update/$1/$2', $write);
        $routes->post('companies/(:num)/billing/(:num)/delete', 'BillingController::delete/$1/$2', $write);
        $routes->post('companies/(:num)/owners', 'OwnersController::store/$1', $write);
        $routes->post('companies/(:num)/owners/(:num)', 'OwnersController::update/$1/$2', $write);
        $routes->post('companies/(:num)/owners/(:num)/promote', 'OwnersController::promote/$1/$2', $write);
        $routes->post('companies/(:num)/owners/(:num)/remove', 'OwnersController::remove/$1/$2', $write);
        $routes->post('companies/(:num)/owners/(:num)/invite', 'CompaniesController::invite/$1/$2', $write);
    });
});
