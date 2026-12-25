<?php

namespace Modules\Passports\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Passports\Models\ScoreModel;
use Modules\Passports\Services\Readiness;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Services\Questions;

/** Which products are not ready for a passport, and why. */
class ReadinessController extends BaseController
{
    use AnswersForms;

    private const PER_PAGE = 20;

    public function index(): string
    {
        $readiness = new Readiness();
        $scores = static fn () => model(ScoreModel::class, false);
        if ($scores()->countAllResults() === 0) {
            $readiness->refresh();
        }
        $page = $scores();
        // The least ready come first.
        $rows = $page->orderBy('blocking > 0', 'DESC', false)->orderBy('score')->orderBy('product_id')->paginate(self::PER_PAGE);
        $ids = array_column($rows, 'product_id');
        $products = $ids === [] ? [] : array_column(model(ProductModel::class, false)->whereIn('id', $ids)->findAll(), null, 'id');
        $ordered = array_values(array_filter(array_map(static fn ($id) => $products[$id] ?? null, $ids)));
        $results = $readiness->of($ordered);
        $readiness->keep($results);

        return view('Modules\Passports\Views\readiness', [
            'title' => lang('Passports.readiness'),
            'products' => $ordered,
            'results' => $results,
            'titles' => $readiness->data->titles(),
            'pager' => $page->pager,
            'summary' => [
                'total' => $scores()->countAllResults(),
                'ready' => $scores()->where(['score' => 100, 'blocking' => 0])->countAllResults(),
                'blocked' => $scores()->where('blocking >', 0)->countAllResults(),
                'without_schema' => $scores()->where('schema_id', null)->countAllResults(),
            ],
            'can' => auth_can('passports.readiness.update'),
        ]);
    }

    public function show(int $id): string
    {
        $product = model(ProductModel::class, false)->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $readiness = new Readiness();
        $results = $readiness->of([$product]);
        $readiness->keep($results);
        $asks = auth_can('passports.readiness.update') && $this->canAsk();

        return view('Modules\Passports\Views\product', [
            'title' => $product['name'],
            'product' => $product,
            'result' => $results[$id],
            'titles' => $readiness->data->titles(),
            'suppliers' => $asks ? model(SupplierModel::class, false)->where('status', 'active')->orderBy('legal_name')->findAll() : [],
        ]);
    }

    public function refresh()
    {
        set_time_limit(600);
        $total = (new Readiness())->refresh();

        return $this->done('passports/readiness', lang('Passports.refreshed', [$total]));
    }

    /** Prepares a request to a supplier with everything that is missing in a product. */
    public function request(int $id)
    {
        $page = 'passports/readiness/' . $id;
        $product = model(ProductModel::class, false)->find($id);
        $supplier = $this->request->getPost('supplier_id');
        $supplier = is_string($supplier) && ctype_digit($supplier) ? model(SupplierModel::class, false)->find((int) $supplier) : null;
        if (!$product || !$supplier || !$this->canAsk()) {
            return $this->refuse($page, lang('Passports.choose_supplier'));
        }
        if (!$supplier['email']) {
            return $this->refuse($page, lang('Passports.supplier_without_email'));
        }
        $readiness = new Readiness();
        $titles = $readiness->data->titles();
        $known = (new Questions())->fields();
        $items = [];
        foreach ($readiness->of([$product])[$id]['gaps'] as $gap) {
            $field = str_starts_with($gap['field'], 'product.') ? substr($gap['field'], 8) : null;
            if ($gap['supplier'] === null) {
                $items[] = [
                    'question' => mb_substr(lang('Passports.question', [$titles[$gap['field']] ?? $gap['field'], $product['name']]), 0, 255),
                    'product_id' => $id,
                    'field' => isset($known[$field]) ? $field : null,
                    'needs_document' => (int) str_starts_with($gap['reason'], 'proof_'),
                    'status' => 'pending',
                ];
            }
        }
        if ($items === []) {
            return $this->refuse($page, lang('Passports.nothing_to_ask'));
        }
        $request = model(RequestModel::class, false)->insert([
            'title' => mb_substr($product['name'], 0, 150),
            'supplier_id' => $supplier['id'],
            'email' => $supplier['email'],
            'locale' => $this->request->getLocale(),
            'due_date' => date('Y-m-d', strtotime('+14 days')),
            'status' => 'draft',
            'public_id' => bin2hex(random_bytes(16)),
        ]);
        foreach ($items as $item) {
            model(ItemModel::class, false)->insert(['request_id' => $request] + $item);
        }

        return $this->done('requests/' . $request, lang('Passports.request_ready'));
    }

    private function canAsk(): bool
    {
        return service('modules')->isEnabled('requests') && auth_can('requests.requests.create');
    }
}
