<?php

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        $user = session('auth.user');

        return is_array($user) ? $user : null;
    }
}

if (!function_exists('auth_role')) {
    function auth_role(): ?array
    {
        $role = session('auth.role');

        return is_array($role) ? $role : null;
    }
}

if (!function_exists('auth_permissions')) {
    function auth_permissions(): array
    {
        $permissions = session('auth.permissions');

        return is_array($permissions) ? $permissions : [];
    }
}

if (!function_exists('auth_can')) {
    function auth_can(string $permission): bool
    {
        return !empty(auth_permissions()[$permission]);
    }
}

if (!function_exists('auth_can_any')) {
    function auth_can_any(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (auth_can((string) $permission)) {
                return true;
            }
        }

        return false;
    }
}
