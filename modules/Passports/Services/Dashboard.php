<?php

namespace Modules\Passports\Services;

use App\Modules\DashboardPart;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Services\Translations;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Models\ScoreModel;
use Modules\Passports\Models\SubmissionModel;

final class Dashboard extends DashboardPart
{
    private const STATUSES = ['draft' => 'grey', 'review' => 'orange', 'approved' => 'teal', 'published' => 'green', 'withdrawn' => 'pink'];
    private const PRODUCTS = 6;

    public function blocks(): array
    {
        $blocks = auth_can('passports.readiness.view') ? $this->readiness() : [];

        return auth_can('passports.passports.view') ? array_merge_recursive($blocks, $this->passports()) : $blocks;
    }

    private function readiness(): array
    {
        $url = site_url('passports/readiness');
        $scores = static fn (): ScoreModel => model(ScoreModel::class, false);
        $average = $scores()->select('AVG(score) AS average', false)->findAll()[0]['average'];
        $ranges = [];
        foreach ([[0, 49], [50, 79], [80, 99], [100, 100]] as [$from, $to]) {
            $ranges[$from === $to ? '100%' : "{$from}–{$to}%"] = $scores()->where(['score >=' => $from, 'score <=' => $to])->countAllResults();
        }

        return [
            'health' => ['percent' => (int) round((float) $average), 'label' => lang('Passports.dash_health'), 'url' => $url],
            'tasks' => self::tasks([[
                'text' => lang('Passports.dash_blocked'),
                'count' => $scores()->where('blocking >', 0)->countAllResults(),
                'icon' => 'bi-shield-exclamation',
                'tone' => 'pink',
                'url' => $url,
            ]]),
            'cards' => [
                [
                    'type' => 'chart',
                    'kind' => 'columns',
                    'title' => lang('Passports.dash_ranges'),
                    'help' => lang('Passports.dash_ranges_help'),
                    'size' => 4,
                    'order' => 30,
                    'url' => $url,
                    'labels' => array_keys($ranges),
                    'series' => [['name' => lang('Catalog.products'), 'data' => array_values($ranges)]],
                    'tones' => ['pink', 'orange', 'blue', 'green'],
                ],
                $this->worst($url),
            ],
        ];
    }

    /** The products furthest from being ready. */
    private function worst(string $url): array
    {
        $rows = model(ScoreModel::class, false)->where('score <', 100)->orderBy('score')->orderBy('product_id')->findAll(self::PRODUCTS);
        $ids = array_column($rows, 'product_id');
        $products = $ids === []
            ? []
            : array_column(Translations::show(model(ProductModel::class, false)->whereIn('id', $ids)->findAll(), ProductModel::class), null, 'id');
        $items = [];
        foreach ($rows as $row) {
            if ($product = $products[$row['product_id']] ?? null) {
                $score = (int) $row['score'];
                $items[] = [
                    'label' => $product['name'],
                    'small' => $product['sku'],
                    'url' => $url . '/' . $product['id'],
                    'percent' => $score,
                    'text' => $score . '%',
                    'tone' => $score >= 80 ? 'blue' : ($score >= 50 ? 'orange' : 'pink'),
                ];
            }
        }

        return [
            'type' => 'bars',
            'title' => lang('Passports.dash_worst'),
            'size' => 6,
            'order' => 55,
            'url' => $url,
            'items' => $items,
            'empty' => lang('Passports.dash_all_ready'),
        ];
    }

    private function passports(): array
    {
        $url = site_url('passports/passports');
        $totals = self::totals(PassportModel::class, 'status');

        return [
            'actions' => [['label' => lang('Passports.passports'), 'url' => $url, 'icon' => 'bi-qr-code']],
            'kpis' => [[
                'label' => lang('Passports.dash_published'),
                'value' => $totals['published'] ?? 0,
                'icon' => 'bi-qr-code',
                'tone' => 'blue',
                'url' => $url,
                'note' => lang('Passports.dash_total', [array_sum($totals)]),
            ]],
            'tasks' => self::tasks([
                ['text' => lang('Passports.dash_review'), 'count' => $totals['review'] ?? 0, 'icon' => 'bi-eye', 'tone' => 'orange', 'url' => $url],
                ['text' => lang('Passports.dash_publish'), 'count' => $totals['approved'] ?? 0, 'icon' => 'bi-globe', 'tone' => 'green', 'url' => $url],
                [
                    'text' => lang('Passports.dash_registry'),
                    'count' => model(SubmissionModel::class, false)->whereIn('status', ['failed', 'rejected'])->countAllResults(),
                    'icon' => 'bi-cloud-slash',
                    'tone' => 'pink',
                    'url' => $url,
                ],
            ]),
            'cards' => [[
                'type' => 'chart',
                'kind' => 'donut',
                'title' => lang('Passports.dash_statuses'),
                'size' => 4,
                'order' => 35,
                'url' => $url,
                'text' => lang('Passports.passports'),
                'labels' => array_map(static fn (string $status): string => lang(($status === 'draft' ? 'Catalog' : 'Passports') . '.status_' . $status), array_keys(self::STATUSES)),
                'series' => [[
                    'name' => lang('Passports.passports'),
                    'data' => array_map(static fn (string $status): int => $totals[$status] ?? 0, array_keys(self::STATUSES)),
                ]],
                'tones' => array_values(self::STATUSES),
            ]],
        ];
    }
}
