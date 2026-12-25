<?php

namespace Modules\Traceability;

use App\Modules\Module as BaseModule;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;
use Modules\Traceability\Models\MaterialModel;
use Modules\Traceability\Controllers\ComponentsController;
use Modules\Traceability\Services\Dashboard;

/** What each product is made of, and each batch and piece that was produced. */
class Module extends BaseModule
{
    public function key(): string
    {
        return 'traceability';
    }

    public function name(): string
    {
        return lang('Traceability.module_name');
    }

    public function description(): string
    {
        return lang('Traceability.module_description');
    }

    public function dashboard(): ?string
    {
        return Dashboard::class;
    }

    public function setup(): array
    {
        return [
            $this->setupStep('materials', 'traceability/materials', 'traceability.materials.create', 'bi-layers', 65, MaterialModel::class),
        ];
    }

    public function search(): array
    {
        return [
            [
                'name' => lang('Traceability.batches'),
                'icon' => 'bi-boxes',
                'permission' => 'traceability.batches.view',
                'model' => BatchModel::class,
                'columns' => ['code'],
                'url' => static fn (array $row): string => 'traceability/batches/' . $row['id'],
            ],
            [
                'name' => lang('Traceability.items'),
                'icon' => 'bi-upc-scan',
                'permission' => 'traceability.batches.view',
                'model' => ItemModel::class,
                'columns' => ['serial', 'rfid'],
                'url' => static fn (array $row): string => 'traceability/batches/' . $row['batch_id'] . '/items?q=' . rawurlencode($row['serial']),
            ],
            [
                'name' => lang('Traceability.materials'),
                'icon' => 'bi-layers',
                'permission' => 'traceability.materials.view',
                'model' => MaterialModel::class,
                'columns' => ['name', 'code'],
                'url' => static fn (array $row): string => 'traceability/materials?q=' . rawurlencode($row['name']),
            ],
        ];
    }

    public function help(): array
    {
        return [
            'materials' => ['paths' => ['traceability/materials'], 'permission' => 'traceability.materials.view', 'icon' => 'bi-layers'],
            'batches' => ['paths' => ['traceability/batches'], 'permission' => 'traceability.batches.view', 'icon' => 'bi-boxes'],
        ];
    }

    public function position(): int
    {
        return 30;
    }

    public function icon(): string
    {
        return 'bi-boxes';
    }

    public function requires(): array
    {
        return ['catalog'];
    }

    public function areas(): array
    {
        return ['materials' => lang('Traceability.materials'), 'batches' => lang('Traceability.batches')];
    }

    public function menu(): array
    {
        $links = [];
        foreach (['materials' => 'bi-layers', 'batches' => 'bi-boxes'] as $area => $icon) {
            $links[] = [
                'path' => 'traceability/' . $area,
                'label' => $this->areas()[$area],
                'permission' => "traceability.{$area}.view",
                'icon' => $icon,
            ];
        }

        return $links;
    }

    public function recordParts(): array
    {
        return ['catalog.products' => [ComponentsController::class]];
    }

    public function entities(): array
    {
        return [
            'trace_materials' => lang('Traceability.materials'),
            'trace_components' => lang('Traceability.components'),
            'trace_batches' => lang('Traceability.batches'),
            'trace_batch_materials' => lang('Traceability.batch_materials'),
            'trace_items' => lang('Traceability.items'),
        ];
    }
}
