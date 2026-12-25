<?php

namespace Modules\Traceability\Services;

use App\Modules\DashboardPart;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;

final class Dashboard extends DashboardPart
{
    private const LIFE = ['produced' => 'blue', 'sold' => 'green', 'returned' => 'orange', 'recycled' => 'teal'];

    public function blocks(): array
    {
        if (!auth_can('traceability.batches.view')) {
            return [];
        }
        $url = site_url('traceability/batches');
        $batches = self::totals(BatchModel::class, 'status');
        $items = self::totals(ItemModel::class, 'status');

        return [
            'kpis' => [[
                'label' => lang('Traceability.items'),
                'value' => array_sum($items),
                'icon' => 'bi-boxes',
                'tone' => 'teal',
                'url' => $url,
                'note' => lang('Traceability.dash_batches', [array_sum($batches)]),
            ]],
            'tasks' => self::tasks([[
                'text' => lang('Traceability.dash_recalled'),
                'count' => $batches['recalled'] ?? 0,
                'icon' => 'bi-exclamation-octagon',
                'tone' => 'pink',
                'url' => $url,
            ]]),
            'cards' => [[
                'type' => 'chart',
                'kind' => 'donut',
                'title' => lang('Traceability.dash_life'),
                'size' => 4,
                'order' => 70,
                'text' => lang('Traceability.items'),
                'labels' => array_map(static fn (string $status): string => lang('Traceability.status_' . $status), array_keys(self::LIFE)),
                'series' => [[
                    'name' => lang('Traceability.items'),
                    'data' => array_map(static fn (string $status): int => $items[$status] ?? 0, array_keys(self::LIFE)),
                ]],
                'tones' => array_values(self::LIFE),
            ]],
        ];
    }
}
