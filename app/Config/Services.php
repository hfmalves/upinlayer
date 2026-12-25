<?php

namespace Config;

use CodeIgniter\Config\BaseService;
use App\Services\TenantContext;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */
    public static function emailTemplate($getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('emailTemplate');
        }

        return new \App\Services\EmailTemplateService();
    }

    public static function roles($getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('roles');
        }

        return new \App\Services\RolesService();
    }

    public static function tenantContext($getShared = true): TenantContext
    {
        if ($getShared) {
            return static::getSharedInstance('tenantContext');
        }

        return new TenantContext();
    }

    public static function modules($getShared = true): \App\Modules\ModuleRegistry
    {
        if ($getShared) {
            return static::getSharedInstance('modules');
        }

        return new \App\Modules\ModuleRegistry();
    }

    public static function audit($getShared = true): \App\Services\AuditService
    {
        if ($getShared) {
            return static::getSharedInstance('audit');
        }

        return new \App\Services\AuditService();
    }

    public static function jobs($getShared = true): \App\Services\Jobs\JobQueue
    {
        if ($getShared) {
            return static::getSharedInstance('jobs');
        }

        return new \App\Services\Jobs\JobQueue();
    }

    public static function files($getShared = true): \App\Services\Files\FileStorage
    {
        if ($getShared) {
            return static::getSharedInstance('files');
        }

        return new \App\Services\Files\FileStorage();
    }

    public static function notifications($getShared = true): \App\Services\NotificationService
    {
        if ($getShared) {
            return static::getSharedInstance('notifications');
        }

        return new \App\Services\NotificationService();
    }

    public static function domains($getShared = true): \App\Services\Domains\CompanyDomains
    {
        if ($getShared) {
            return static::getSharedInstance('domains');
        }

        return new \App\Services\Domains\CompanyDomains();
    }

    /**
     * Lets the pages use the address of the request, so that a company stays in its own domain.
     * DomainFilter refuses the ones that do not belong to any company.
     */
    public static function siteurifactory(
        ?App $config = null,
        ?\CodeIgniter\Superglobals $superglobals = null,
        bool $getShared = true,
    ) {
        if ($getShared) {
            return static::getSharedInstance('siteurifactory', $config, $superglobals);
        }
        $config = clone ($config ?? config(App::class));
        $superglobals ??= static::get('superglobals');
        if (static::domains()->requestHost() !== null) {
            $config->allowedHostnames[] = explode(':', (string) $superglobals->server('HTTP_HOST'), 2)[0];
        }

        return new \CodeIgniter\HTTP\SiteURIFactory($config, $superglobals);
    }
}
