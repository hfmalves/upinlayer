<?php

namespace Modules\Evidence\Services;

use App\Modules\DashboardPart;
use Modules\Evidence\Models\DocumentModel;

final class Dashboard extends DashboardPart
{
    private const MONTHS = 12;

    public function blocks(): array
    {
        if (!auth_can('evidence.documents.view')) {
            return [];
        }
        $url = site_url('evidence/documents');
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+30 days'));
        $documents = static fn (array $where): int => model(DocumentModel::class, false)->where($where)->countAllResults();
        $approved = $documents(['status' => 'approved']);
        $expired = $documents(['status' => 'approved', 'expires_at <' => $today]);

        return [
            'kpis' => [[
                'label' => lang('Evidence.dash_valid'),
                'value' => $approved - $expired,
                'icon' => 'bi-patch-check',
                'tone' => 'green',
                'url' => $url,
                'note' => lang('Evidence.dash_expired_note', [$expired]),
            ]],
            'tasks' => self::tasks([
                ['text' => lang('Evidence.dash_expired'), 'count' => $expired, 'icon' => 'bi-calendar-x', 'tone' => 'pink', 'url' => $url],
                [
                    'text' => lang('Evidence.dash_soon'),
                    'count' => $documents(['status' => 'approved', 'expires_at >=' => $today, 'expires_at <=' => $soon]),
                    'icon' => 'bi-hourglass-split',
                    'tone' => 'orange',
                    'url' => $url,
                ],
                ['text' => lang('Evidence.dash_pending'), 'count' => $documents(['status' => 'pending']), 'icon' => 'bi-file-earmark-check', 'tone' => 'teal', 'url' => $url],
            ]),
            'cards' => [$this->calendar($today)],
        ];
    }

    /** Documents that end in each of the next months. */
    private function calendar(string $today): array
    {
        $first = new \DateTimeImmutable('first day of this month');
        $months = [];
        for ($i = 0; $i < self::MONTHS; $i++) {
            $months[$first->modify("+{$i} months")->format('Y-m')] = 0;
        }
        $rows = model(DocumentModel::class, false)
            ->select('expires_at')
            ->where(['status' => 'approved', 'expires_at >=' => $today, 'expires_at <' => $first->modify('+' . self::MONTHS . ' months')->format('Y-m-d')])
            ->findAll();
        foreach ($rows as $row) {
            $months[substr($row['expires_at'], 0, 7)]++;
        }

        return [
            'type' => 'chart',
            'kind' => 'columns',
            'title' => lang('Evidence.dash_calendar'),
            'help' => lang('Evidence.dash_calendar_help'),
            'size' => 8,
            'order' => 65,
            'url' => site_url('evidence/documents'),
            'labels' => array_map(static fn (string $month): string => substr($month, 5) . '/' . substr($month, 2, 2), array_keys($months)),
            'series' => [['name' => lang('Evidence.documents'), 'data' => array_values($months), 'tone' => 'orange']],
        ];
    }
}
