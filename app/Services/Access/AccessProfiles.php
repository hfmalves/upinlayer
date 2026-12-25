<?php

namespace App\Services\Access;

/** System roles and access groups that every company starts with. */
final class AccessProfiles
{
    /** Always has every permission, so a company never loses access to itself. */
    public const OWNER = 'owner';

    public const ALL = [
        self::OWNER => ['name' => 'Titular', 'description' => 'Acesso completo ao tenant.'],
        'administrator' => ['name' => 'Administrador', 'description' => 'Administração do tenant.'],
        'viewer' => ['name' => 'Consulta', 'description' => 'Acesso de leitura.'],
    ];

    /** Role given to new users until they are placed in a group. */
    public const DEFAULT_ROLE = 'viewer';

    public static function allows(string $profile, string $permissionKey): bool
    {
        return in_array($profile, ['owner', 'administrator'], true) ||
            ($profile === 'viewer' &&
                str_ends_with($permissionKey, '.view') &&
                $permissionKey !== 'settings.audit.view');
    }
}
