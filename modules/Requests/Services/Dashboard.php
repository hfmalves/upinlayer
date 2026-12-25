<?php

namespace Modules\Requests\Services;

use App\Modules\DashboardPart;
use Modules\Catalog\Models\SupplierModel;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;

final class Dashboard extends DashboardPart
{
    private const REQUESTS = 1000;
    private const SUPPLIERS = 6;

    public function blocks(): array
    {
        if (!auth_can('requests.requests.view')) {
            return [];
        }
        $url = site_url('requests');
        $requests = static fn (array $where): int => model(RequestModel::class, false)->where($where)->countAllResults();
        $late = $requests(['status' => 'sent', 'due_date <' => date('Y-m-d')]);

        return [
            'actions' => [['label' => lang('Requests.dash_ask'), 'url' => $url, 'icon' => 'bi-send']],
            'kpis' => [[
                'label' => lang('Requests.dash_waiting'),
                'value' => $requests(['status' => 'sent']),
                'icon' => 'bi-send',
                'tone' => 'orange',
                'url' => $url,
                'note' => lang('Requests.dash_late_note', [$late]),
            ]],
            'tasks' => self::tasks([
                [
                    'text' => lang('Requests.dash_review'),
                    'count' => model(ItemModel::class, false)->where('status', 'answered')->countAllResults(),
                    'icon' => 'bi-chat-square-text',
                    'tone' => 'green',
                    'url' => $url,
                ],
                ['text' => lang('Requests.dash_late'), 'count' => $late, 'icon' => 'bi-alarm', 'tone' => 'pink', 'url' => $url],
            ]),
            'cards' => [$this->suppliers()],
        ];
    }

    /** Who answers and who does not, the slowest first. */
    private function suppliers(): array
    {
        $requests = model(RequestModel::class, false)
            ->select('id, supplier_id')
            ->where('status !=', 'draft')
            ->orderBy('id', 'DESC')
            ->findAll(self::REQUESTS);
        $owners = array_column($requests, 'supplier_id', 'id');
        $rows = $owners === [] ? [] : model(ItemModel::class, false)
            ->select('request_id, status, COUNT(*) AS total')
            ->whereIn('request_id', array_keys($owners))
            ->groupBy('request_id, status')
            ->findAll();
        $asked = $answered = [];
        foreach ($rows as $row) {
            $supplier = $owners[$row['request_id']];
            $asked[$supplier] = ($asked[$supplier] ?? 0) + (int) $row['total'];
            $answered[$supplier] = ($answered[$supplier] ?? 0) + (in_array($row['status'], ['answered', 'accepted'], true) ? (int) $row['total'] : 0);
        }
        $names = $asked === [] ? [] : array_column(model(SupplierModel::class, false)->whereIn('id', array_keys($asked))->findAll(), 'legal_name', 'id');
        $items = [];
        foreach ($asked as $supplier => $total) {
            $percent = self::percent($answered[$supplier], $total);
            $items[] = [
                'label' => $names[$supplier] ?? '—',
                'percent' => $percent,
                'text' => $answered[$supplier] . '/' . $total,
                'tone' => $percent >= 80 ? 'green' : ($percent >= 40 ? 'orange' : 'pink'),
            ];
        }
        usort($items, static fn (array $a, array $b): int => $a['percent'] <=> $b['percent']);

        return [
            'type' => 'bars',
            'title' => lang('Requests.dash_suppliers'),
            'help' => lang('Requests.dash_suppliers_help'),
            'size' => 6,
            'order' => 60,
            'url' => site_url('requests'),
            'items' => array_slice($items, 0, self::SUPPLIERS),
        ];
    }
}
