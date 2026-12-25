<?php

namespace App\Models\Settings\Users;

use CodeIgniter\Model;
use InvalidArgumentException;
use RuntimeException;

class UserManagementModel extends Model
{
    protected $table = 'users';
    private const PUBLIC_FIELDS = 'id, name, email, phone, status, two_factor_enabled, email_verified_at, last_login_at, last_login_ip, login_attempts, blocked_until, created_at, updated_at';

    private function tenant(int $clientId): void
    {
        if ($clientId < 1) {
            throw new InvalidArgumentException('Invalid client.');
        }
    }

    public function userForClient(int $clientId, int $id): ?array
    {
        $this->tenant($clientId);
        $row = $this->db
            ->table('users')
            ->select(self::PUBLIC_FIELDS)
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->where('id', $id)
            ->get()
            ->getRowArray();
        if ($row) {
            $row['status'] = (int) $row['status'];
            $row['two_factor_enabled'] = (bool) (int) $row['two_factor_enabled'];
            $row['login_attempts'] = (int) $row['login_attempts'];
        }

        return $row;
    }

    public function groupsForClient(int $clientId): array
    {
        $this->tenant($clientId);

        return $this->db
            ->table('settings_permission_groups')
            ->select('id, name, description, is_active')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->orderBy('name')
            ->get()
            ->getResultArray();
    }

    public function listingForClient(int $clientId): array
    {
        $this->tenant($clientId);
        $groups = array_column($this->groupsForClient($clientId), null, 'id');
        $assigned = array_column(
            $this->db
                ->table('settings_user_groups')
                ->select('user_id, group_id')
                ->where('client_id', $clientId)
                ->where('deleted_at', null)
                ->get()
                ->getResultArray(),
            'group_id',
            'user_id',
        );
        $rows = $this->db
            ->table('users')
            ->select(self::PUBLIC_FIELDS)
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->orderBy('name')
            ->get()
            ->getResultArray();
        $stats = ['total' => count($rows), 'active' => 0, 'blocked' => 0, 'no_group' => 0];
        $data = [];
        foreach ($rows as $row) {
            $groupId = (int) ($assigned[$row['id']] ?? 0);
            $blocked = $row['blocked_until'] !== null && $row['blocked_until'] > date('Y-m-d H:i:s');
            $stats['active'] += (int) ((bool) $row['status']);
            $stats['blocked'] += (int) $blocked;
            $stats['no_group'] += (int) !isset($groups[$groupId]);
            $data[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'active' => (bool) $row['status'],
                'blocked' => $blocked,
                'two_factor_enabled' => (bool) $row['two_factor_enabled'],
                'group' => $groups[$groupId]['name'] ?? '',
                'last_login_at' => $row['last_login_at'],
                'email_verified_at' => $row['email_verified_at'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['data' => $data, 'stats' => $stats];
    }

    public function detailForClient(int $clientId, int $id): ?array
    {
        $user = $this->userForClient($clientId, $id);
        if (!$user) {
            return null;
        }
        $assignment = $this->db
            ->table('settings_user_groups')
            ->where('client_id', $clientId)
            ->where('user_id', $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        $groupId = (int) ($assignment['group_id'] ?? 0);
        $rules = $groupId
            ? array_column(
                $this->db
                    ->table('settings_permission_group_rules')
                    ->where('client_id', $clientId)
                    ->where('group_id', $groupId)
                    ->where('deleted_at', null)
                    ->get()
                    ->getResultArray(),
                'allowed',
                'permission_id',
            )
            : [];
        $overrides = array_column(
            $this->db
                ->table('settings_user_permission_overrides')
                ->where('client_id', $clientId)
                ->where('user_id', $id)
                ->where('deleted_at', null)
                ->get()
                ->getResultArray(),
            'allowed',
            'permission_id',
        );
        $permissions = $this->db
            ->table('settings_permissions')
            ->select('id, module, area, action, permission_key, name')
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->whereIn('module', service('modules')->permissionModules($clientId))
            ->orderBy('sort_order')
            ->get()
            ->getResultArray();

        return [
            'user' => $user,
            'group_id' => $groupId,
            'groups' => $this->groupsForClient($clientId),
            'rules' => $rules,
            'overrides' => $overrides,
            'permissions' => $permissions,
        ];
    }

    public function emailAvailable(string $email, int $exceptId = 0): bool
    {
        $query = $this->db->table('users')->where('email', $email);
        if ($exceptId) {
            $query->where('id !=', $exceptId);
        }

        return $query->countAllResults() === 0;
    }

    public function saveProfile(int $clientId, int $id, array $input, int $actorId): int
    {
        $this->tenant($clientId);
        if ($id && !$this->userForClient($clientId, $id)) {
            throw new InvalidArgumentException('not_found');
        }
        if ($id === $actorId && !(bool) $input['status']) {
            throw new InvalidArgumentException('self_disable');
        }
        $existing = $id ? $this->userForClient($clientId, $id) : null;
        $data = [
            'name' => trim($input['name']),
            'email' => trim($input['email']),
            'phone' => trim($input['phone'] ?? '') ?: null,
            'status' => (int) $input['status'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($existing && strcasecmp($existing['email'], $data['email']) !== 0) {
            $data['email_verified_at'] = null;
        }
        $this->db->transBegin();
        try {
            if ($id) {
                $this->db
                    ->table('users')
                    ->where('client_id', $clientId)
                    ->where('id', $id)
                    ->where('deleted_at', null)
                    ->update($data);
                if (!empty($input['group_id'])) {
                    $current = $this->db
                        ->table('settings_user_groups')
                        ->where('client_id', $clientId)
                        ->where('user_id', $id)
                        ->where('deleted_at', null)
                        ->get()
                        ->getRowArray();
                    if ((int) ($current['group_id'] ?? 0) !== (int) $input['group_id']) {
                        $this->assignGroup($clientId, $id, (int) $input['group_id']);
                    }
                }
            } else {
                $group = empty($input['group_id']) ? null : $this->validGroup($clientId, (int) $input['group_id']);
                $role = $this->db
                    ->table('roles')
                    ->where('deleted_at', null)
                    ->where('is_default', 1)
                    ->groupStart()
                    ->where('client_id', $clientId)
                    ->orWhere('client_id', null)
                    ->groupEnd()
                    ->orderBy('client_id', 'DESC')
                    ->get()
                    ->getRowArray();
                if (!$role) {
                    throw new InvalidArgumentException('no_default_role');
                }
                if ($this->db->tableExists('plans') && $this->db->tableExists('clients')) {
                    $plan = $this->db
                        ->table('clients c')
                        ->select('p.max_users')
                        ->join('plans p', 'p.id = c.plan_id')
                        ->where('c.id', $clientId)
                        ->get()
                        ->getRowArray();
                    $count = $this->db
                        ->table('users')
                        ->where('client_id', $clientId)
                        ->where('deleted_at', null)
                        ->countAllResults();
                    if ($plan && (int) $plan['max_users'] > 0 && $count >= (int) $plan['max_users']) {
                        throw new InvalidArgumentException('plan_limit');
                    }
                }
                $this->db
                    ->table('users')
                    ->insert(
                        $data + [
                            'client_id' => $clientId,
                            'password' => password_hash(
                                $input['password'] ?? bin2hex(random_bytes(32)),
                                PASSWORD_DEFAULT,
                            ),
                            'created_at' => date('Y-m-d H:i:s'),
                        ],
                    );
                $id = (int) $this->db->insertID();
                $this->db
                    ->table('roles_users')
                    ->insert(['user_id' => $id, 'role_id' => $role['id'], 'created_at' => date('Y-m-d H:i:s')]);
                if ($group) {
                    $this->db
                        ->table('settings_user_groups')
                        ->insert([
                            'client_id' => $clientId,
                            'user_id' => $id,
                            'group_id' => $group['id'],
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                }
            }
            if (!$this->db->transStatus()) {
                throw new RuntimeException('User save failed.');
            }
            $this->db->transCommit();
            $changes = service('audit')->diff($existing ?? [], array_diff_key($data, ['email_verified_at' => 1]));
            if ($changes) {
                service('audit')->record(
                    $existing ? 'update' : 'create',
                    'users',
                    $id,
                    $changes,
                    $data['name'],
                    $clientId,
                );
            }

            return $id;
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    /** Only before the first sign-in, so nobody can take over an account in use. */
    public function setInitialPassword(int $clientId, int $id, string $password): void
    {
        $user = $this->userForClient($clientId, $id);
        if (!$user) {
            throw new InvalidArgumentException('not_found');
        }
        if ($user['last_login_at']) {
            throw new InvalidArgumentException('already_joined');
        }
        $this->db
            ->table('users')
            ->where('client_id', $clientId)
            ->where('id', $id)
            ->where('last_login_at', null)
            ->update(['password' => password_hash($password, PASSWORD_DEFAULT), 'updated_at' => date('Y-m-d H:i:s')]);
        $this->db->table('users_tokens')->where('user_id', $id)->where('revoked', 0)->update(['revoked' => 1]);
        service('audit')->record('password_changed', 'users', $id, [], $user['name'], $clientId);
    }

    private function validGroup(int $clientId, int $groupId): array
    {
        $group = $this->db
            ->table('settings_permission_groups')
            ->where('client_id', $clientId)
            ->where('id', $groupId)
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!$group) {
            throw new InvalidArgumentException('invalid_group');
        }

        return $group;
    }

    public function assignGroup(int $clientId, int $id, int $groupId): void
    {
        $this->tenant($clientId);
        if (!$this->userForClient($clientId, $id)) {
            throw new InvalidArgumentException('not_found');
        }
        $group = $this->validGroup($clientId, $groupId);
        $existing = $this->db
            ->table('settings_user_groups')
            ->where('client_id', $clientId)
            ->where('user_id', $id)
            ->get()
            ->getRowArray();
        if ($existing) {
            $this->db
                ->table('settings_user_groups')
                ->where('client_id', $clientId)
                ->where('id', $existing['id'])
                ->update(['group_id' => $groupId, 'deleted_at' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $this->db
                ->table('settings_user_groups')
                ->insert([
                    'client_id' => $clientId,
                    'user_id' => $id,
                    'group_id' => $groupId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
        }
        if (!$this->db->transStatus()) {
            throw new RuntimeException('Group save failed.');
        }
        $previous =
            $existing && !$existing['deleted_at']
                ? $this->db
                    ->table('settings_permission_groups')
                    ->select('name')
                    ->where('id', $existing['group_id'])
                    ->get()
                    ->getRowArray()
                : null;
        $changes = service('audit')->diff(['group_id' => $previous['name'] ?? null], ['group_id' => $group['name']]);
        if ($changes) {
            service('audit')->record(
                'update',
                'users',
                $id,
                $changes,
                $this->userForClient($clientId, $id)['name'],
                $clientId,
            );
        }
    }

    public function saveOverrides(int $clientId, int $id, array $overrides): void
    {
        $this->tenant($clientId);
        if (!$this->userForClient($clientId, $id)) {
            throw new InvalidArgumentException('not_found');
        }
        $permissionKeys = array_column(
            $this->db
                ->table('settings_permissions')
                ->select('id, permission_key')
                ->where('is_active', 1)
                ->where('deleted_at', null)
                ->whereIn('module', service('modules')->permissionModules($clientId))
                ->get()
                ->getResultArray(),
            'permission_key',
            'id',
        );
        $permissions = array_keys($permissionKeys);
        foreach ($overrides as $permissionId => $value) {
            if (
                !in_array((int) $permissionId, array_map('intval', $permissions), true) ||
                !in_array((string) $value, ['inherit', '0', '1'], true)
            ) {
                throw new InvalidArgumentException('invalid_permission');
            }
        }
        $this->db->transBegin();
        try {
            $previous = array_column(
                $this->db
                    ->table('settings_user_permission_overrides')
                    ->where('client_id', $clientId)
                    ->where('user_id', $id)
                    ->get()
                    ->getResultArray(),
                'allowed',
                'permission_id',
            );
            $this->db
                ->table('settings_user_permission_overrides')
                ->where('client_id', $clientId)
                ->where('user_id', $id)
                ->whereIn('permission_id', $permissions ?: [0])
                ->delete();
            foreach ($overrides as $permissionId => $value) {
                if ((string) $value === 'inherit') {
                    continue;
                }
                $this->db
                    ->table('settings_user_permission_overrides')
                    ->insert([
                        'client_id' => $clientId,
                        'user_id' => $id,
                        'permission_id' => (int) $permissionId,
                        'allowed' => (int) $value,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
            }
            if (!$this->db->transStatus()) {
                throw new RuntimeException('Permissions save failed.');
            }
            $this->db->transCommit();
            $before = $after = [];
            foreach ($permissionKeys as $permissionId => $key) {
                $before[$key] = (string) ($previous[$permissionId] ?? 'inherit');
                $after[$key] = (string) ($overrides[$permissionId] ?? 'inherit');
            }
            $changes = service('audit')->diff($before, $after);
            if ($changes) {
                service('audit')->record(
                    'permissions_changed',
                    'users',
                    $id,
                    $changes,
                    $this->userForClient($clientId, $id)['name'],
                    $clientId,
                );
            }
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }
}
