<?php

namespace App\Database\Seeds;

use App\Models\Platform\PlatformAdminsModel;
use CodeIgniter\Database\Seeder;

/** Demonstration administrator. In production use "php spark admin:create". */
class PlatformAdminSeeder extends Seeder
{
    public const EMAIL = 'admin@demo.mvc-sync.local';

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('Em produção, crie o administrador com "php spark admin:create".');
        }
        $admins = new PlatformAdminsModel($this->db);
        if ($admins->where('email', self::EMAIL)->first()) {
            return;
        }
        $admins->savePassword(self::EMAIL, 'Super Admin', 'Password123');
    }
}
