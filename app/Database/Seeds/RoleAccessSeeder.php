<?php

namespace App\Database\Seeds;

use App\Services\Access\AccessProfiles;
use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Database\Seeder;
use Faker\Factory;

class RoleAccessSeeder extends Seeder
{
    private const DEFAULT_PASSWORD = 'Password123';
    private const EMAIL_DOMAIN = 'demo.mvc-sync.local';

    private string $now;
    private \Faker\Generator $faker;

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException(
                'O RoleAccessSeeder cria contas de demonstração e não pode executar em produção.',
            );
        }
        $this->now = date('Y-m-d H:i:s');
        $this->faker = Factory::create('pt_PT');

        $this->db->transStart();

        $clients = $this->db
            ->table('clients')
            ->select('id,name,slug')
            // Never in other companies: the password of these accounts is public.
            ->whereIn('slug', ['demo-lisboa', 'demo-porto'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if ($clients === []) {
            throw new \RuntimeException('Não existem clientes para criar roles e utilizadores.');
        }

        $provisioner = new TenantProvisioner($this->db);
        $total = 0;
        foreach ($clients as $client) {
            $clientId = (int) $client['id'];
            $provisioner->provision($clientId);
            foreach (AccessProfiles::ALL as $slug => $profile) {
                $userId = $this->upsertRoleUser(
                    $clientId,
                    (string) $client['name'],
                    (string) $client['slug'],
                    $slug,
                    $profile['name'],
                    1,
                );
                $provisioner->assignProfile($clientId, $userId, $slug);
                $total++;
            }
        }

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Falha ao semear roles, permissões e utilizadores.');
        }

        echo 'RoleAccessSeeder executado com sucesso: ' . $total . " utilizadores demo.\n";
    }

    private function upsertRoleUser(
        int $clientId,
        string $clientName,
        string $clientSlug,
        string $roleSlug,
        string $roleName,
        int $sequence,
    ): int {
        $email = $this->demoEmail($clientSlug, $roleSlug, $sequence);
        $existing = $this->db->table('users')->select('id')->where('email', $email)->get()->getRowArray();

        $data = [
            'client_id' => $clientId,
            'name' => $roleName . ' ' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT) . ' - ' . $clientName,
            'email' => $email,
            'phone' => null,
            'avatar' => null,
            'two_factor_enabled' => 0,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'email_verified_at' => $this->now,
            'last_login_at' => null,
            'last_login_ip' => null,
            'login_attempts' => 0,
            'blocked_until' => null,
            'status' => 1,
            'updated_at' => $this->now,
        ];

        if ($existing) {
            $this->db->table('users')->where('id', (int) $existing['id'])->update($data);

            return (int) $existing['id'];
        }

        $data['uuid'] = $this->faker->uuid();
        $data['password'] = password_hash(self::DEFAULT_PASSWORD, PASSWORD_DEFAULT);
        $data['created_at'] = $this->now;
        $this->db->table('users')->insert($data);

        return (int) $this->db->insertID();
    }

    private function demoEmail(string $clientSlug, string $roleSlug, int $sequence): string
    {
        $sequencePart = $sequence === 1 ? '' : '.' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);

        return $roleSlug . $sequencePart . '.' . $clientSlug . '@' . self::EMAIL_DOMAIN;
    }
}
