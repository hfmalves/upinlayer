<?php

namespace App\Database\Seeds;

use Faker\Factory;
use Faker\Generator;
use RuntimeException;

/** Base data plus two demonstration companies. */
class MainSeeder extends BaseSeeder
{
    private const DEMO_EMAIL_DOMAIN = 'demo.mvc-sync.local';
    private Generator $faker;
    private string $now;

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('O MainSeeder cria contas de demonstração e não pode executar em produção.');
        }
        $this->faker = Factory::create('pt_PT');
        $this->now = date('Y-m-d H:i:s');
        parent::run();
        $this->seedClients();
        $this->seedEmailTemplates($this->demoClientIds());
        $this->call(RoleAccessSeeder::class);
        $this->call(SettingsSeeder::class);
        $this->call(BillingHistorySeeder::class);
        $this->call(PlatformAdminSeeder::class);
    }

    private function demoClientIds(): array
    {
        return array_map('intval', array_column($this->demoClients(), 'id'));
    }

    private function clientDefinitions(): array
    {
        return [
            [
                'name' => 'Empresa Lisboa',
                'slug' => 'demo-lisboa',
                'email' => 'lisboa@' . self::DEMO_EMAIL_DOMAIN,
                'plan_slug' => 'business',
            ],
            [
                'name' => 'Empresa Porto',
                'slug' => 'demo-porto',
                'email' => 'porto@' . self::DEMO_EMAIL_DOMAIN,
                'plan_slug' => 'enterprise',
            ],
        ];
    }

    private function seedClients(): void
    {
        $planRows = $this->db
            ->table('plans')
            ->select('id,slug')
            ->whereIn('slug', ['free', 'starter', 'pro', 'business', 'enterprise'])
            ->get()
            ->getResultArray();
        $planIds = array_column($planRows, 'id', 'slug');

        if (count($planIds) !== 5) {
            throw new RuntimeException('Os planos necessários para os clientes demo não foram criados.');
        }

        foreach ($this->clientDefinitions() as $client) {
            $planSlug = $client['plan_slug'];
            unset($client['plan_slug']);

            $existing = $this->db->table('clients')->select('id')->where('slug', $client['slug'])->get()->getRowArray();

            $data = array_merge($client, [
                'plan_id' => (int) $planIds[$planSlug],
                'plan_start_date' => date('Y-m-d'),
                'plan_end_date' => date('Y-m-d', strtotime('+1 year')),
                'country' => 'Portugal',
                'timezone' => 'Europe/Lisbon',
                'locale' => 'pt',
                'status' => 1,
                'updated_at' => $this->now,
                'deleted_at' => null,
            ]);

            if ($existing) {
                $this->db->table('clients')->where('id', (int) $existing['id'])->update($data);
                continue;
            }

            $data['uuid'] = $this->faker->uuid();
            $data['created_at'] = $this->now;
            $this->db->table('clients')->insert($data);
        }
    }

    private function demoClients(): array
    {
        return $this->db
            ->table('clients')
            ->select('id,name,slug,email,plan_id')
            ->like('email', '@' . self::DEMO_EMAIL_DOMAIN, 'before')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
