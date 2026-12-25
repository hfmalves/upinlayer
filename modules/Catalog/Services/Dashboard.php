<?php

namespace Modules\Catalog\Services;

use App\Modules\DashboardPart;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\PhotoModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\StatusModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Catalog\Models\TranslationModel;
use Modules\Catalog\Models\VariantModel;

final class Dashboard extends DashboardPart
{
    private const CATEGORIES = 6;
    private const PHOTOS = 12;
    private const FLAGS = ['pt' => 'pt', 'en' => 'us', 'es' => 'es', 'fr' => 'fr', 'it' => 'it', 'ch' => 'cn'];

    public function blocks(): array
    {
        if (!auth_can('catalog.products.view')) {
            return [];
        }
        $url = site_url('catalog/products');
        $products = static fn (): ProductModel => model(ProductModel::class, false);
        $total = $products()->countAllResults();
        $stages = self::totals(ProductModel::class, 'status');
        $margin = $products()
            ->select('AVG((price - cost_price) * 100 / price) AS margin', false)
            ->where(['price >' => 0, 'cost_price IS NOT NULL' => null])
            ->findAll()[0]['margin'];
        $withPhoto = array_column(model(PhotoModel::class, false)->select('product_id')->groupBy('product_id')->findAll(), 'product_id');
        $used = $products()->select('id')->where('status !=', 'archived')->findAll();

        return [
            'actions' => [['label' => lang('Catalog.products'), 'url' => $url, 'icon' => 'bi-tag']],
            'kpis' => [
                [
                    'label' => lang('Catalog.products'),
                    'value' => $total,
                    'icon' => 'bi-tags',
                    'tone' => 'blue',
                    'url' => $url,
                    'note' => lang('Catalog.dash_available', [$stages['active'] ?? 0]),
                ],
                [
                    'label' => lang('Catalog.variants'),
                    'value' => model(VariantModel::class, false)->countAllResults(),
                    'icon' => 'bi-grid-3x3-gap',
                    'tone' => 'purple',
                    'note' => lang('Catalog.dash_margin', [$margin === null ? '—' : round((float) $margin) . '%']),
                ],
                ...$this->suppliers(),
            ],
            'tasks' => self::tasks([
                [
                    'text' => lang('Catalog.dash_no_photo'),
                    'count' => count(array_diff(array_column($used, 'id'), $withPhoto)),
                    'icon' => 'bi-camera',
                    'tone' => 'blue',
                    'url' => $url,
                ],
                [
                    'text' => lang('Catalog.dash_no_price'),
                    'count' => $products()->where(['price' => null, 'status !=' => 'archived'])->countAllResults(),
                    'icon' => 'bi-currency-euro',
                    'tone' => 'orange',
                    'url' => $url,
                ],
                [
                    'text' => lang('Catalog.dash_no_category'),
                    'count' => $products()->where(['category_id' => null, 'status !=' => 'archived'])->countAllResults(),
                    'icon' => 'bi-diagram-3',
                    'tone' => 'purple',
                    'url' => $url,
                ],
            ]),
            'cards' => [$this->path($stages), $this->categories(), $this->translations($total), $this->photos()],
        ];
    }

    private function suppliers(): array
    {
        if (!auth_can('catalog.suppliers.view')) {
            return [];
        }
        $totals = self::totals(SupplierModel::class, 'status');

        return [[
            'label' => lang('Catalog.suppliers'),
            'value' => array_sum($totals),
            'icon' => 'bi-truck',
            'tone' => 'teal',
            'url' => site_url('catalog/suppliers'),
            'note' => lang('Catalog.dash_active', [$totals['active'] ?? 0]),
        ]];
    }

    /** The process of the products, with the statuses that the company created. */
    private function path(array $stages): array
    {
        $statuses = Translations::show(model(StatusModel::class, false)->orderBy('position')->orderBy('name')->findAll(), StatusModel::class);
        $items = [];
        if ($statuses === []) {
            foreach (['draft' => 'grey', 'active' => 'green', 'archived' => 'pink'] as $stage => $tone) {
                $items[] = ['label' => lang('Catalog.status_' . $stage), 'count' => $stages[$stage] ?? 0, 'tone' => $tone];
            }
        } else {
            $counts = self::totals(ProductModel::class, 'status_id', ['status_id IS NOT NULL' => null]);
            // Products from before the company created its statuses are in the first one with the same meaning.
            $old = self::totals(ProductModel::class, 'status', ['status_id' => null]);
            foreach ($statuses as $status) {
                $items[] = [
                    'label' => $status['name'],
                    'count' => ($counts[$status['id']] ?? 0) + ($old[$status['stage']] ?? 0),
                    'tone' => self::TONES[$status['color']] ?? 'grey',
                ];
                unset($old[$status['stage']]);
            }
        }

        return [
            'type' => 'steps',
            'title' => lang('Catalog.dash_path'),
            'help' => lang('Catalog.dash_path_help'),
            'size' => 12,
            'order' => 10,
            'url' => site_url('catalog/products'),
            'items' => $items,
        ];
    }

    /** By the first level of the tree. */
    private function categories(): array
    {
        $tree = model(CategoryModel::class, false)->tree();
        $totals = [];
        foreach (self::totals(ProductModel::class, 'category_id') as $id => $count) {
            $name = isset($tree[$id]) ? $tree[$tree[$id]['ids'][0]]['path'] : lang('Catalog.dash_without_category');
            $totals[$name] = ($totals[$name] ?? 0) + $count;
        }
        arsort($totals);
        if (count($totals) > self::CATEGORIES) {
            $rest = array_sum(array_slice($totals, self::CATEGORIES - 1, null, true));
            $totals = array_slice($totals, 0, self::CATEGORIES - 1, true) + [lang('Catalog.dash_others') => $rest];
        }

        return [
            'type' => 'chart',
            'kind' => 'donut',
            'title' => lang('Catalog.dash_categories'),
            'size' => 4,
            'order' => 40,
            'text' => lang('Catalog.products'),
            'labels' => array_map(strval(...), array_keys($totals)),
            'series' => [['name' => lang('Catalog.products'), 'data' => array_values($totals)]],
            'tones' => array_slice(['blue', 'teal', 'orange', 'purple', 'green', 'grey'], 0, count($totals)),
        ];
    }

    /** How much of the names is written in each language of the company. */
    private function translations(int $products): array
    {
        $done = self::totals(TranslationModel::class, 'locale', ['owner_type' => 'product', 'field' => 'name']);
        $items = [];
        foreach (Translations::languages() as $order => $locale) {
            $percent = $order === 0 ? ($products > 0 ? 100 : 0) : min(100, self::percent($done[$locale] ?? 0, $products));
            $items[] = [
                'label' => lang('auth.languages.' . $locale),
                'flag' => self::FLAGS[$locale] ?? 'xx',
                'percent' => $percent,
                'text' => $percent . '%',
                'tone' => $percent === 100 ? 'green' : ($percent >= 50 ? 'orange' : 'pink'),
            ];
        }

        return [
            'type' => 'bars',
            'title' => lang('Catalog.dash_translations'),
            'size' => 4,
            'order' => 75,
            'items' => $items,
        ];
    }

    private function photos(): array
    {
        $rows = model(ProductModel::class, false)->orderBy('updated_at', 'DESC')->orderBy('id')->findAll(self::PHOTOS);
        $rows = Translations::show($rows, ProductModel::class);
        $photos = Photos::of(array_map(intval(...), array_column($rows, 'id')));
        $statuses = array_column(Translations::show(model(StatusModel::class, false)->findAll(), StatusModel::class), null, 'id');
        $items = [];
        foreach ($rows as $row) {
            $photo = $photos[(int) $row['id']][0] ?? null;
            $status = $statuses[$row['status_id']] ?? null;
            $items[] = [
                'title' => $row['name'],
                'small' => $row['sku'],
                'url' => site_url('catalog/products/' . $row['id']),
                'image' => $photo ? site_url('catalog/products/photo/' . $photo['file_uuid']) : null,
                'badge' => $status['name'] ?? lang('Catalog.status_' . $row['status']),
                'tone' => $status ? self::TONES[$status['color']] ?? 'grey' : 'grey',
            ];
        }

        return [
            'type' => 'photos',
            'title' => lang('Catalog.dash_latest'),
            'size' => 8,
            'order' => 90,
            'url' => site_url('catalog/products'),
            'items' => $items,
        ];
    }
}
