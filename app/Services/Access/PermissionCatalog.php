<?php

namespace App\Services\Access;

final class PermissionCatalog
{
    public static function ordered(array $permissions): array
    {
        $modules = array_flip([...self::baseModules(), ...array_keys(service('modules')->all())]);
        $positions = array_flip(array_column(self::definitions(), 'permission_key'));
        usort($permissions, static function (array $left, array $right) use ($modules, $positions): int {
            return [
                $modules[$left['module']] ?? 99,
                $positions[$left['permission_key']] ?? 9999,
                $left['sort_order'] ?? 0,
                $left['id'],
            ] <=> [
                $modules[$right['module']] ?? 99,
                $positions[$right['permission_key']] ?? 9999,
                $right['sort_order'] ?? 0,
                $right['id'],
            ];
        });

        return $permissions;
    }

    /** Permissions of the base and of every installed module. */
    public static function definitions(): array
    {
        $result = self::base();
        foreach (service('modules')->all() as $module) {
            array_push($result, ...$module->permissions());
        }

        return $result;
    }

    /** @return list<string> */
    public static function baseModules(): array
    {
        return array_values(array_unique(array_column(self::base(), 'module')));
    }

    /** @return array{module: string, area: string} Labels of a permission in the current language. */
    public static function labels(array $permission): array
    {
        [$module, $area] = [$permission['module'], (string) $permission['area']];
        if ($installed = service('modules')->all()[$module] ?? null) {
            return ['module' => $installed->name(), 'area' => $installed->areas()[$area] ?? $permission['name']];
        }
        $label = static fn (string $key, string $default): string => lang('Admin/Menu.' . $key) === 'Admin/Menu.' . $key
            ? $default
            : lang('Admin/Menu.' . $key);

        return [
            'module' => $label($module, ucfirst($module)),
            'area' => $label($module === 'settings' ? 'settings_' . $area : ($area ?: $module), $permission['name']),
        ];
    }

    /** The areas of a product belong to its modules (see modules/), not here. */
    private static function base(): array
    {
        $result = [
            [
                'module' => 'dashboard',
                'area' => null,
                'action' => 'view',
                'permission_key' => 'dashboard.view',
                'name' => 'Ver painel',
                'description' => 'Acesso ao painel principal.',
                'sort_order' => 1,
            ],
        ];
        $modules = [
            'settings' => [
                'company' => 'Empresa',
                'emails' => 'Emails',
                'users' => 'Utilizadores',
                'permissions' => 'Grupos de acesso',
                'audit' => 'Registo de ações',
            ],
        ];
        foreach ($modules as $module => $areas) {
            foreach ($areas as $area => $label) {
                foreach (
                    ['view' => 'Ver', 'create' => 'Criar', 'update' => 'Editar', 'delete' => 'Eliminar'] as $action => $verb
                ) {
                    if ($area === 'audit' && $action !== 'view') {
                        continue;
                    } // The log is read-only.
                    $key = ($module === 'settings' ? 'settings.' : '') . $area . '.' . $action;
                    $result[] = [
                        'module' => $module,
                        'area' => $area,
                        'action' => $action,
                        'permission_key' => $key,
                        'name' => $verb . ' ' . $label,
                        'description' => $verb . ' ' . $label . '.',
                        'sort_order' => count($result) + 1,
                    ];
                }
            }
        }

        return $result;
    }
}
