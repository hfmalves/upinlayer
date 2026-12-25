<?php

namespace App\Services\Access;

use CodeIgniter\Database\BaseConnection;

/** Adds the permissions missing from the database. Existing grants and denies are never changed. */
final class PermissionCatalogSync
{
    public function __construct(private BaseConnection $db)
    {
    }

    public function sync(): void
    {
        $this->db->transBegin();
        try {
            foreach (PermissionCatalog::definitions() as $definition) {
                $this->syncGroups($definition);
                if ($this->db->tableExists('permissions')) {
                    $this->syncRoles($definition);
                }
            }
            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Permission catalog sync failed.');
            }
            $this->db->transCommit();
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    private function syncGroups(array $definition): void
    {
        $now = date('Y-m-d H:i:s');
        if (
            $this->db
                ->table('settings_permissions')
                ->where('permission_key', $definition['permission_key'])
                ->countAllResults()
        ) {
            return;
        }
        $this->db
            ->table('settings_permissions')
            ->insert($definition + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $permissionId = (int) $this->db->insertID();
        foreach (
            $this->db->table('settings_permission_groups')->where('deleted_at', null)->get()->getResultArray() as $group
        ) {
            // Custom groups start without the new permission.
            $allowed =
                (bool) $group['is_system'] && AccessProfiles::allows($group['code'], $definition['permission_key']);
            $this->db
                ->table('settings_permission_group_rules')
                ->insert([
                    'client_id' => $group['client_id'],
                    'group_id' => $group['id'],
                    'permission_id' => $permissionId,
                    'allowed' => (int) $allowed,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
        }
    }

    private function syncRoles(array $definition): void
    {
        $now = date('Y-m-d H:i:s');
        if ($this->db->table('permissions')->where('slug', $definition['permission_key'])->countAllResults()) {
            return;
        }
        $this->db->table('permissions')->insert([
            'uuid' => self::uuid(),
            'name' => $definition['name'],
            'slug' => $definition['permission_key'],
            'module' => $definition['module'] . ($definition['area'] ? '.' . $definition['area'] : ''),
            'action' => $definition['action'],
            'description' => $definition['description'],
            'is_system' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $permissionId = (int) $this->db->insertID();
        foreach (
            $this->db->table('roles')->where('is_system', 1)->where('deleted_at', null)->get()->getResultArray() as $role
        ) {
            if (AccessProfiles::allows($role['slug'], $definition['permission_key'])) {
                $this->db
                    ->table('roles_permissions')
                    ->insert(['role_id' => $role['id'], 'permission_id' => $permissionId]);
            }
        }
    }

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
