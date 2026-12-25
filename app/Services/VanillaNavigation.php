<?php

namespace App\Services;

use App\Services\Plans\PlanStatus;

final class VanillaNavigation
{
    public function context(): array
    {
        $clientId = (int) current_tenant_id();
        $db = db_connect();
        $company =
            $clientId > 0
                ? $db
                    ->table('clients')
                    ->select('name, plan_end_date')
                    ->where('id', $clientId)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray()
                : null;
        $definitions = [
            ['dashboard', 'dashboard', 'bi-speedometer2', lang('Admin/Menu.dashboard'), null],
            ['general', 'settings', 'bi-gear', lang('Admin/SettingsNavigation.title'), null],
            [
                'company',
                'settings/company',
                'bi-buildings',
                lang('Admin/Menu.settings_company'),
                'settings.company.view',
            ],
            ['emails', 'settings/emails', 'bi-envelope', lang('Admin/Menu.settings_emails'), 'settings.emails.view'],
            ['users', 'settings/users', 'bi-people', lang('Admin/Menu.settings_users'), 'settings.users.view'],
            [
                'permissions',
                'settings/permissions',
                'bi-shield-check',
                lang('Admin/Menu.settings_permissions'),
                'settings.permissions.view',
            ],
            ['audit', 'settings/audit', 'bi-clock-history', lang('Admin/Menu.settings_audit'), 'settings.audit.view'],
            [
                'plan',
                'settings/company/plan',
                'bi-box',
                lang('Admin/SettingsNavigation.plan_title'),
                'settings.company.view',
            ],
        ];
        $hasSettings = auth_can_any([
            'settings.company.view',
            'settings.emails.view',
            'settings.users.view',
            'settings.permissions.view',
            'settings.audit.view',
        ]);
        $links = [];
        foreach ($definitions as [$key, $path, $icon, $label, $permission]) {
            if (($key === 'general' && !$hasSettings) || ($permission !== null && !auth_can($permission))) {
                continue;
            }
            $count = null;
            if ($clientId > 0 && in_array($key, ['users', 'permissions'], true)) {
                $count = $db
                    ->table($key === 'users' ? 'users' : 'settings_permission_groups')
                    ->where('client_id', $clientId)
                    ->where('deleted_at', null)
                    ->countAllResults();
            }
            $links[] = compact('key', 'path', 'icon', 'label', 'count');
        }
        $path = trim(service('request')->getUri()->getPath(), '/');
        $active = ['settings' => 'general', 'help' => 'help'][$path] ?? 'dashboard';
        foreach (array_reverse($links) as $link) {
            if (
                $path === $link['path'] ||
                ($link['path'] !== 'settings' && str_starts_with($path, $link['path'] . '/'))
            ) {
                $active = $link['key'];
                break;
            }
        }
        $modules = [];
        $current = null;
        foreach ($clientId > 0 ? service('modules')->enabledFor($clientId) : [] as $key) {
            $module = service('modules')->all()[$key];
            $menu = array_values(
                array_filter($module->menu(), static fn (array $link): bool => auth_can($link['permission'])),
            );
            if ($menu === []) {
                continue;
            }
            $modules[$key] = ['name' => $module->name(), 'icon' => $module->icon(), 'links' => $menu];
            foreach ($menu as $link) {
                if (
                    ($path === $link['path'] || str_starts_with($path, $link['path'] . '/')) &&
                    strlen($link['path']) > strlen($current ?? '')
                ) {
                    $current = $link['path'];
                }
            }
        }
        if ($current !== null) {
            $active = 'module';
        }
        $user = session('auth.user') ?? [];
        $parts = preg_split('/\s+/u', trim((string) ($user['name'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        $initials = mb_strtoupper(
            mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''),
        );

        return [
            'vanillaLinks' => $links,
            'vanillaModules' => $modules,
            'vanillaModulePath' => $current,
            'vanillaActive' => $active,
            'vanillaPlan' => $company ? PlanStatus::of($company) : null,
            'vanillaNotifications' =>
                $clientId > 0 ? service('notifications')->latest((int) (auth_user()['id'] ?? 0)) : [],
            'vanillaCompany' => $company['name'] ?? '',
            'vanillaUser' => $user,
            'vanillaInitials' => $initials,
            'vanillaIsSettings' => $path === 'settings' || str_starts_with($path, 'settings/'),
        ];
    }
}
