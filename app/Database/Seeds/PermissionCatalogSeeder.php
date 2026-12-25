<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Services\Access\PermissionCatalogSync;

class PermissionCatalogSeeder extends Seeder
{
    public function run()
    {
        (new PermissionCatalogSync($this->db))->sync();
    }
}
