<?php

namespace Modules\Api\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Api\Controllers\KeysController;
use Modules\Api\Models\KeyModel;
use Modules\Catalog\Database\Seeds\WritesRecords;

/** A key that nobody knows: it only shows the list. */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    protected function company(int $id, string $slug): void
    {
        $this->record(KeysController::class, KeyModel::class, ['name' => 'Loja online (demonstração)'], ['access' => 'read', 'costs' => '0', 'status' => 'active']);
    }
}
