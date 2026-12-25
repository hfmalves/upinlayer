<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Base of the sample records of the application and of each module. It only writes in the demonstration companies and
 * only adds what is missing, so it can be repeated without losing changes made by hand.
 */
abstract class DemoData extends Seeder
{
    public const COMPANIES = ['demo-lisboa', 'demo-porto'];

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('Os dados de demonstração não podem ser criados em produção.');
        }
        $companies = $this->db
            ->table('clients')
            ->select('id, slug')
            ->whereIn('slug', self::COMPANIES)
            ->where('deleted_at', null)
            ->orderBy('id')
            ->get()
            ->getResultArray();
        foreach ($companies as $company) {
            $id = (int) $company['id'];
            service('tenantContext')->run($id, fn () => $this->company($id, $company['slug']));
        }
    }

    /** Runs inside the company, so the models only reach its data. */
    abstract protected function company(int $id, string $slug): void;
}
