<?php

namespace Modules\Channels\Services;

use App\Modules\DashboardPart;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\NameModel;
use Modules\Channels\Models\RunModel;

final class Dashboard extends DashboardPart
{
    private const DAYS = 14;

    public function blocks(): array
    {
        if (!auth_can('channels.channels.view')) {
            return [];
        }
        $url = site_url('channels');
        $since = date('Y-m-d', strtotime('-' . (self::DAYS - 1) . ' days'));
        $runs = self::totals(RunModel::class, 'direction', ['created_at >=' => $since]);

        return [
            'actions' => [['label' => lang('Channels.dash_exchange'), 'url' => $url, 'icon' => 'bi-arrow-left-right']],
            'kpis' => [[
                'label' => lang('Channels.channels'),
                'value' => model(ChannelModel::class, false)->where('status', 'active')->countAllResults(),
                'icon' => 'bi-arrow-left-right',
                'tone' => 'purple',
                'url' => $url,
                'note' => lang('Channels.dash_runs', [$runs['import'] ?? 0, $runs['export'] ?? 0]),
            ]],
            'tasks' => self::tasks([
                [
                    'text' => lang('Channels.dash_names'),
                    'count' => model(NameModel::class, false)->where(['option_id' => null, 'category_id' => null])->countAllResults(),
                    'icon' => 'bi-translate',
                    'tone' => 'purple',
                    'url' => $url,
                ],
                ['text' => lang('Channels.dash_failed'), 'count' => $this->broken(), 'icon' => 'bi-plug', 'tone' => 'pink', 'url' => $url],
            ]),
            'cards' => [$this->imports($since, $url)],
        ];
    }

    /** Active channels whose last run failed. */
    private function broken(): int
    {
        $last = array_column(model(RunModel::class, false)->select('MAX(id) AS last', false)->groupBy('channel_id')->findAll(), 'last');
        $failed = $last === [] ? [] : array_column(model(RunModel::class, false)->whereIn('id', $last)->where('status', 'failed')->findAll(), 'channel_id');

        return $failed === [] ? 0 : model(ChannelModel::class, false)->whereIn('id', $failed)->where('status', 'active')->countAllResults();
    }

    private function imports(string $since, string $url): array
    {
        $days = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $days[date('Y-m-d', strtotime("{$since} +{$i} days"))] = ['created' => 0, 'updated' => 0, 'failed' => 0];
        }
        $rows = model(RunModel::class, false)
            ->select('created_at, created, updated, failed')
            ->where(['direction' => 'import', 'created_at >=' => $since])
            ->findAll();
        foreach ($rows as $row) {
            foreach ($days[substr($row['created_at'], 0, 10)] ?? [] as $name => $unused) {
                $days[substr($row['created_at'], 0, 10)][$name] += (int) $row[$name];
            }
        }
        $series = [];
        foreach (['created' => 'green', 'updated' => 'blue', 'failed' => 'pink'] as $name => $tone) {
            $series[] = ['name' => lang('Channels.dash_' . ($name === 'failed' ? 'failed_rows' : $name)), 'data' => array_column($days, $name), 'tone' => $tone];
        }

        return [
            'type' => 'chart',
            'kind' => 'columns',
            'title' => lang('Channels.dash_imports'),
            'help' => lang('Channels.dash_imports_help', [self::DAYS]),
            'size' => 8,
            'order' => 80,
            'url' => $url,
            'labels' => array_map(static fn (string $day): string => substr($day, 8) . '/' . substr($day, 5, 2), array_keys($days)),
            'series' => $series,
        ];
    }
}
