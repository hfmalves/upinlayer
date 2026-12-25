<?php

namespace App\Services\Platform;

use App\Services\Access\AccessProfiles;
use App\Services\Access\PermissionCatalogSync;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;

/** The only way to create a company: used by the platform area and by the seeders. */
final class TenantProvisioner
{
    private const SIGNATURES = [
        'pt' => 'Cumprimentos,',
        'en' => 'Kind regards,',
        'es' => 'Saludos cordiales,',
        'fr' => 'Cordialement,',
        'it' => 'Cordiali saluti,',
        'ch' => '此致，',
    ];

    private string $now;

    public function __construct(private BaseConnection $db)
    {
        $this->now = date('Y-m-d H:i:s');
    }

    /**
     * Creates the company, its defaults and the owner account. The owner has no usable password until invited.
     *
     * @param array{name:string, plan_id:int} $company
     * @param array{name:string, email:string} $owner
     *
     * @return array{client_id:int, user_id:int}
     */
    public function create(array $company, array $owner): array
    {
        $plan = $this->db
            ->table('plans')
            ->where('id', (int) $company['plan_id'])
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!$plan) {
            throw new InvalidArgumentException('invalid_plan');
        }
        $owner['email'] = mb_strtolower(trim($owner['email']));
        // The email is unique across every company, deleted accounts included.
        if ($this->db->table('users')->where('email', trim($owner['email']))->countAllResults()) {
            throw new InvalidArgumentException('email_used');
        }
        $this->db->transBegin();
        try {
            $this->db->table('clients')->insert([
                'uuid' => PermissionCatalogSync::uuid(),
                'name' => trim($company['name']),
                'slug' => $this->slug($company['name']),
                'email' => trim($owner['email']),
                'plan_id' => (int) $plan['id'],
                'plan_start_date' => date('Y-m-d'),
                'status' => 1,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
            $clientId = (int) $this->db->insertID();
            $this->provision($clientId);
            $userId = $this->owner($clientId, $owner);
            if (!$this->db->transStatus()) {
                throw new RuntimeException('Company creation failed.');
            }
            $this->db->transCommit();

            return ['client_id' => $clientId, 'user_id' => $userId];
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    /** Fills in whatever a company is missing. Values already saved are kept. */
    public function provision(int $clientId): void
    {
        $client = $this->db->table('clients')->where('id', $clientId)->get()->getRowArray();
        if (!$client) {
            throw new InvalidArgumentException('not_found');
        }
        $this->insertMissing(
            'settings_company',
            ['client_id' => $clientId],
            [
                'company_name' => $client['name'],
                'trade_name' => $client['name'],
                'language' => 'pt-PT',
                'timezone' => 'Europe/Lisbon',
                'currency_code' => 'EUR',
            ],
        );
        $this->insertMissing(
            'settings_emails',
            ['client_id' => $clientId],
            [
                'sender_name' => $client['name'],
                'sender_email' => null,
                'reply_to_email' => null,
                'email_signature' => self::SIGNATURES['pt'] . '<br>' . esc($client['name']),
            ],
        );
        $this->signatures($clientId, $client['name']);
        $this->roles($clientId);
        $this->groups($clientId);
        $this->subdomain($clientId, $client['slug']);
    }

    private function subdomain(int $clientId, string $slug): void
    {
        $domain = service('domains')->suggest($slug);
        if ($domain !== null) {
            $this->insertMissing(
                'client_domains',
                ['client_id' => $clientId, 'context' => 'admin', 'type' => 'subdomain'],
                ['domain' => $domain, 'is_primary' => 1, 'is_verified' => 1, 'status' => 1],
            );
        }
    }

    private function signatures(int $clientId, string $name): void
    {
        $settings = $this->db->table('settings_emails')->where('client_id', $clientId)->get()->getRowArray();
        foreach (config(\Config\App::class)->supportedLocales as $locale) {
            if (!isset(self::SIGNATURES[$locale])) {
                throw new RuntimeException("Missing email signature translation: {$locale}");
            }
            $signature = self::SIGNATURES[$locale] . '<br>' . esc($settings['sender_name'] ?? $name);
            if ($locale === 'pt' && trim((string) ($settings['email_signature'] ?? '')) !== '') {
                $signature = $settings['email_signature'];
            }
            $this->insertMissing(
                'settings_email_signatures',
                ['client_id' => $clientId, 'locale' => $locale],
                ['signature_html' => $signature],
            );
        }
    }

    private function roles(int $clientId): void
    {
        $permissions = $this->db->table('permissions')->where('deleted_at', null)->get()->getResultArray();
        foreach (AccessProfiles::ALL as $slug => $profile) {
            [$roleId, $created] = $this->insertMissing(
                'roles',
                ['client_id' => $clientId, 'slug' => $slug],
                $profile + [
                    'uuid' => PermissionCatalogSync::uuid(),
                    'is_system' => 1,
                    'is_default' => (int) ($slug === AccessProfiles::DEFAULT_ROLE),
                ],
            );
            if (!$created) {
                continue;
            }
            foreach ($permissions as $permission) {
                if (AccessProfiles::allows($slug, $permission['slug'])) {
                    $this->db
                        ->table('roles_permissions')
                        ->insert(['role_id' => $roleId, 'permission_id' => $permission['id']]);
                }
            }
        }
    }

    private function groups(int $clientId): void
    {
        $permissions = $this->db->table('settings_permissions')->where('deleted_at', null)->get()->getResultArray();
        foreach (AccessProfiles::ALL as $code => $profile) {
            [$groupId] = $this->insertMissing(
                'settings_permission_groups',
                ['client_id' => $clientId, 'code' => $code],
                $profile + ['is_system' => 1, 'is_active' => 1],
            );
            foreach ($permissions as $permission) {
                $this->insertMissing(
                    'settings_permission_group_rules',
                    ['client_id' => $clientId, 'group_id' => $groupId, 'permission_id' => (int) $permission['id']],
                    ['allowed' => (int) AccessProfiles::allows($code, $permission['permission_key'])],
                );
            }
        }
    }

    private function owner(int $clientId, array $owner): int
    {
        $this->db->table('users')->insert([
            'uuid' => PermissionCatalogSync::uuid(),
            'client_id' => $clientId,
            'name' => trim($owner['name']),
            'email' => trim($owner['email']),
            'password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'status' => 1,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
        $userId = (int) $this->db->insertID();
        $this->assignProfile($clientId, $userId, 'owner');

        return $userId;
    }

    /** Puts a user without a group in one of the system groups, with the matching role. */
    public function assignProfile(int $clientId, int $userId, string $profile): void
    {
        $role = $this->db->table('roles')->where('client_id', $clientId)->where('slug', $profile)->get()->getRowArray();
        $group = $this->db
            ->table('settings_permission_groups')
            ->where('client_id', $clientId)
            ->where('code', $profile)
            ->get()
            ->getRowArray();
        if (!$role || !$group) {
            throw new RuntimeException('Company has no profile ' . $profile . '.');
        }
        $this->db->table('roles_users')->where('user_id', $userId)->delete();
        $this->db
            ->table('roles_users')
            ->insert(['user_id' => $userId, 'role_id' => $role['id'], 'created_at' => $this->now]);
        $this->insertMissing(
            'settings_user_groups',
            ['client_id' => $clientId, 'user_id' => $userId],
            ['group_id' => $group['id']],
        );
    }

    /** @return array{0:int, 1:bool} Row id and whether it was created now. */
    private function insertMissing(string $table, array $key, array $values): array
    {
        $existing = $this->db->table($table)->select('id')->where($key)->get()->getRowArray();
        if ($existing) {
            return [(int) $existing['id'], false];
        }
        $this->db->table($table)->insert($key + $values + ['created_at' => $this->now, 'updated_at' => $this->now]);

        return [(int) $this->db->insertID(), true];
    }

    private function slug(string $name): string
    {
        helper(['url', 'text']);
        $base = mb_substr(url_title(convert_accented_characters($name), '-', true), 0, 120) ?: 'empresa';
        $slug = $base;
        for ($suffix = 2; $this->db->table('clients')->where('slug', $slug)->countAllResults(); $suffix++) {
            $slug = $base . '-' . $suffix;
        }

        return $slug;
    }
}
