<?php

namespace Modules\Traceability;

use App\Modules\Module as BaseModule;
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
