<?php

namespace App\Services;

use App\Models\Roles\PermissionsModel;
use App\Models\Roles\RolesModel;
use App\Models\Roles\RolesPermissionsModel;
use App\Models\Roles\RolesUserPermissions;
use App\Models\Roles\RolesUsersModel;
use App\Models\Users\UsersModel;
use App\Services\Access\AccessProfiles;
use CodeIgniter\Database\BaseConnection;

class RolesService
{
    protected RolesUsersModel $rolesUsers;
    protected RolesPermissionsModel $rolesPermissions;
    protected RolesUserPermissions $rolesUserPermissions;
    protected PermissionsModel $permissions;
    protected RolesModel $roles;
    protected UsersModel $users;
    protected BaseConnection $db;

    public function __construct()
    {
        $this->rolesUsers = new RolesUsersModel();
        $this->rolesPermissions = new RolesPermissionsModel();
        $this->rolesUserPermissions = new RolesUserPermissions();
        $this->permissions = new PermissionsModel();
        $this->roles = new RolesModel();
        $this->users = new UsersModel();
        $this->db = db_connect();
    }

    public function role(int $userId): ?array
    {
        $user = $this->users->find($userId);

        if (!$user) {
            return null;
        }

        return $this->rolesUsers
            ->select('roles.*')
            ->join('roles', 'roles.id = roles_users.role_id', 'inner')
            ->where('roles_users.user_id', $userId)
            ->groupStart()
            ->where('roles.client_id', $user['client_id'])
            ->orWhere('roles.client_id', null)
            ->groupEnd()
            ->orderBy('roles.client_id', 'DESC')
            ->first();
    }

    public function permissions(int $userId, bool $forceRefresh = false): array
    {
        $sessionUserId = (int) (session('auth.user.id') ?? 0);

        if (!$forceRefresh && $sessionUserId === $userId && session()->has('auth.permissions')) {
            $cached = session('auth.permissions');

            return is_array($cached) ? $cached : [];
        }

        $user = $this->users->find($userId);

        if (!$user) {
            return [];
        }

        $permissions = [];
        // Company users get nothing from their base role until they are placed in a group.
        $hasAccess =
            empty($user['client_id']) ||
            !$this->db->tableExists('settings_user_groups') ||
            $this->activeGroup($userId, (int) $user['client_id']) !== null;
        $role = $hasAccess ? $this->role($userId) : null;

        if ($role) {
            $rolePermissions = $this->rolesPermissions->where('role_id', $role['id'])->findAll();

            $permissionIds = array_map('intval', array_column($rolePermissions, 'permission_id'));

            if ($permissionIds !== []) {
                foreach ($this->permissions->whereIn('id', $permissionIds)->findAll() as $permission) {
                    $permissions[$permission['slug']] = true;
                }
            }
        }

        $userOverrides = $this->rolesUserPermissions->where('user_id', $userId)->findAll();

        $overridePermissionIds = array_map('intval', array_column($userOverrides, 'permission_id'));

        if ($overridePermissionIds !== []) {
            $overrideMap = [];

            foreach ($userOverrides as $override) {
                $overrideMap[(int) $override['permission_id']] = (bool) $override['allowed'];
            }

            foreach ($this->permissions->whereIn('id', $overridePermissionIds)->findAll() as $permission) {
                $permissions[$permission['slug']] = $overrideMap[(int) $permission['id']] ?? false;
            }
        }

        return service('modules')->filterPermissions(
            array_merge($permissions, $this->settingsPermissions($userId, $user)),
            (int) $user['client_id'],
        );
    }

    public function can(string $permission, ?int $userId = null): bool
    {
        $userId = $userId ?? (int) (session('auth.user.id') ?? 0);

        if ($userId <= 0) {
            return false;
        }

        $permissions = $this->permissions($userId);

        return (bool) ($permissions[$permission] ?? false);
    }

    public function hasRole(string $roleSlug, ?int $userId = null): bool
    {
        $userId = $userId ?? (int) (session('auth.user.id') ?? 0);

        if ($userId <= 0) {
            return false;
        }

        $role = $this->role($userId);

        return $role !== null && $role['slug'] === $roleSlug;
    }

    public function hasAnyRole(array $roles, ?int $userId = null): bool
    {
        $userId = $userId ?? (int) (session('auth.user.id') ?? 0);

        if ($userId <= 0) {
            return false;
        }

        $role = $this->role($userId);

        return $role !== null && in_array($role['slug'], $roles, true);
    }

    public function refreshSession(int $userId): array
    {
        $permissions = $this->permissions($userId, true);
        $role = $this->role($userId);
        $auth = session('auth');

        if (!is_array($auth)) {
            $auth = [];
        }

        $auth['role'] = $role;
        $auth['permissions'] = $permissions;

        session()->set('auth', $auth);
        session()->set('permissions', array_keys(array_filter($permissions)));

        return $auth;
    }

    /** The group that gives access to the user. A deactivated group gives none, except the one of the owners. */
    private function activeGroup(int $userId, int $clientId): ?array
    {
        return $this->db
            ->table('settings_user_groups sug')
            ->select('g.id, g.code')
            ->join('settings_permission_groups g', 'g.id = sug.group_id AND g.client_id = sug.client_id', 'inner')
            ->where('sug.client_id', $clientId)
            ->where('sug.user_id', $userId)
            ->where('sug.deleted_at', null)
            ->where('g.deleted_at', null)
            ->groupStart()
            ->where('g.is_active', 1)
            ->orWhere('g.code', AccessProfiles::OWNER)
            ->groupEnd()
            ->get()
            ->getRowArray();
    }

    private function settingsPermissions(int $userId, ?array $user = null): array
    {
        $user ??= $this->users->find($userId);

        if (
            !$user ||
            !$this->db->tableExists('settings_permissions') ||
            !$this->db->tableExists('settings_user_groups') ||
            !$this->db->tableExists('settings_permission_group_rules') ||
            !$this->db->tableExists('settings_user_permission_overrides')
        ) {
            return [];
        }

        $permissions = [];
        $clientId = (int) ($user['client_id'] ?? 0);

        $group = $this->activeGroup($userId, $clientId);
        $groupId = (int) ($group['id'] ?? 0);

        if ($group !== null && $group['code'] === AccessProfiles::OWNER) {
            $rows = $this->db
                ->table('settings_permissions')
                ->select('permission_key')
                ->where('is_active', 1)
                ->where('deleted_at', null)
                ->get()
                ->getResultArray();

            return array_fill_keys(array_column($rows, 'permission_key'), true);
        }

        if ($groupId > 0) {
            $rows = $this->db
                ->table('settings_permission_group_rules spgr')
                ->select('sp.permission_key, spgr.allowed')
                ->join('settings_permissions sp', 'sp.id = spgr.permission_id', 'inner')
                ->where('spgr.client_id', $clientId)
                ->where('spgr.group_id', $groupId)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $permissions[$row['permission_key']] = (bool) $row['allowed'];
            }
        }

        $overrideRows = $this->db
            ->table('settings_user_permission_overrides supo')
            ->select('sp.permission_key, supo.allowed')
            ->join('settings_permissions sp', 'sp.id = supo.permission_id', 'inner')
            ->where('supo.client_id', $clientId)
            ->where('supo.user_id', $userId)
            ->get()
            ->getResultArray();

        foreach ($overrideRows as $row) {
            $permissions[$row['permission_key']] = (bool) $row['allowed'];
        }

        return $permissions;
    }
}
