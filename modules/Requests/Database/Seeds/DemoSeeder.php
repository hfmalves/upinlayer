<?php

namespace Modules\Requests\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Catalog\Database\Seeds\WritesRecords;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Requests\Controllers;
use Modules\Requests\Models;

/** One request in each situation. No email is sent: the addresses end in ".example". */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    protected function company(int $id, string $slug): void
    {
        $products = array_column(model(ProductModel::class, false)->orderBy('id')->findAll(3), 'id');
        $suppliers = model(SupplierModel::class, false)->where('email IS NOT NULL')->orderBy('id')->findAll(3);
        if (count($products) < 3 || $suppliers === []) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        // Item: question, product, field, document, status, answer and note.
        $requests = [
            ['Dados da nova coleção (demonstração)', 'draft', [], [
                ['Qual é a marca do artigo?', $products[0], 'brand', 0, 'pending', null, null],
            ]],
            ['Certificados em falta (demonstração)', 'sent', ['sent_at' => $now], [
                ['Envie o certificado de composição.', $products[1], '', 1, 'pending', null, null],
                ['Qual é o código HS do artigo?', $products[1], 'hs_code', 0, 'returned', '611020', 'Confirme o código, por favor.'],
            ]],
            ['Descrição dos artigos (demonstração)', 'submitted', ['sent_at' => $now, 'submitted_at' => $now], [
                ['Descreva o artigo.', $products[2], 'description', 0, 'answered', 'Descrição enviada pelo fornecedor.', null],
                ['Envie o relatório de ensaio.', $products[2], '', 1, 'answered', 'Segue em anexo.', null],
            ]],
            ['Origem dos materiais (demonstração)', 'closed', ['sent_at' => $now, 'submitted_at' => $now], [
                ['De que país vem a matéria-prima?', '', '', 0, 'accepted', 'Portugal', null],
            ]],
        ];
        foreach ($requests as $position => [$title, $status, $dates, $items]) {
            if (model(Models\RequestModel::class, false)->where('title', $title)->countAllResults() > 0) {
                continue;
            }
            $supplier = $suppliers[$position % count($suppliers)];
            $request = $this->record(Controllers\RequestsController::class, Models\RequestModel::class, ['title' => $title], [
                'supplier_id' => $supplier['id'],
                'email' => $supplier['email'],
                'locale' => 'pt',
                // Far enough for the reminders not to start.
                'due_date' => date('Y-m-d', strtotime('+1 year')),
                'message' => 'Pedido de demonstração.',
            ]);
            $row = model(Models\RequestModel::class, false)->find($request);
            foreach ($items as [$question, $product, $field, $document, $state, $answer, $note]) {
                $item = $this->record(Controllers\ItemsController::class, Models\ItemModel::class, ['question' => $question], [
                    'product_id' => $product,
                    'field' => $field,
                    'needs_document' => $document,
                ], ['request_id' => $row]);
                $file = $document && $state === 'answered' ? $this->file($item) : null;
                model(Models\ItemModel::class, false)->update($item, [
                    'status' => $state,
                    'answer' => $answer,
                    'note' => $note,
                    'file_uuid' => $file['uuid'] ?? null,
                    'file_name' => $file['name'] ?? null,
                    'expires_at' => $file ? date('Y-m-d', strtotime('+1 year')) : null,
                ]);
            }
            model(Models\RequestModel::class, false)->update($request, ['status' => $status] + $dates);
        }
    }

    private function file(int $item): array
    {
        $source = tempnam(sys_get_temp_dir(), 'demo');
        try {
            file_put_contents($source, "Relatório de demonstração, sem valor legal.\n");

            return service('files')->store($source, "resposta-{$item}.txt", 'supplier_request_items', $item, 'requests.requests.view');
        } finally {
            unlink($source);
        }
    }
}
