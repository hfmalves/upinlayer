<?php

namespace Modules\Evidence\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Catalog\Database\Seeds\WritesRecords;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Evidence\Controllers;
use Modules\Evidence\Models;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\MaterialModel;

/** Documents in every situation: approved, waiting, rejected, about to expire and expired. */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    private const PRODUCTS = 6;

    protected function company(int $id, string $slug): void
    {
        $products = array_column(model(ProductModel::class, false)->orderBy('id')->findAll(self::PRODUCTS), 'id');
        $suppliers = array_column(model(SupplierModel::class, false)->orderBy('id')->findAll(), 'id');
        $material = model(MaterialModel::class, false)->orderBy('id')->first();
        $batch = model(BatchModel::class, false)->orderBy('id')->first();
        if ($products === [] || $suppliers === [] || !$material || !$batch) {
            return;
        }
        $day = static fn (string $when): string => date('Y-m-d', strtotime($when));
        $documents = [
            ['Certificado de composição (demonstração)', 'certificate', $day('-2 months'), $day('+10 months'), 'approved', array_map(
                static fn (string $product): array => ['p' . $product, 'trace.composition'],
                $products,
            )],
            ['Declaração do fornecedor (demonstração)', 'declaration', $day('-1 month'), '', 'approved', [['s' . $suppliers[0], '']]],
            ['Relatório de ensaio (demonstração)', 'test', $day('-1 week'), $day('+2 years'), 'pending', [['b' . $batch['id'], '']]],
            ['Certificado a terminar (demonstração)', 'certificate', $day('-11 months'), $day('+20 days'), 'approved', [['m' . $material['id'], '']]],
            ['Certificado fora de prazo (demonstração)', 'certificate', $day('-2 years'), $day('-1 month'), 'approved', [['p' . $products[0], 'product.name']]],
            ['Fatura recusada (demonstração)', 'invoice', $day('-3 months'), '', 'rejected', [['p' . $products[0], '']]],
        ];
        $reviewer = $this->db->table('users')->where(['client_id' => $id, 'deleted_at' => null])->orderBy('id')->get(1)->getRowArray()['id'] ?? null;
        foreach ($documents as $position => [$name, $type, $issued, $expires, $status, $targets]) {
            $document = $this->record(Controllers\DocumentsController::class, Models\DocumentModel::class, ['name' => $name], [
                'type' => $type,
                'number' => sprintf('DOC-%03d', $position + 1),
                'issuer' => 'Entidade de exemplo',
                'supplier_id' => $suppliers[$position % count($suppliers)],
                'issued_at' => $issued,
                'expires_at' => $expires,
                'description' => 'Documento inventado, sem valor legal.',
            ]);
            $row = model(Models\DocumentModel::class, false)->find($document);
            if ($row['file_uuid'] !== null) {
                continue;
            }
            $file = $this->file($document, $name);
            model(Models\DocumentModel::class, false)->update($document, [
                'file_uuid' => $file['uuid'],
                'file_name' => $file['name'],
                'status' => $status,
                'reviewed_by' => $status === 'pending' ? null : $reviewer,
                'reviewed_at' => $status === 'pending' ? null : date('Y-m-d H:i:s'),
            ]);
            foreach ($targets as [$target, $field]) {
                $this->link($row, $target, $field);
            }
        }
    }

    private function link(array $document, string $target, string $field): void
    {
        $form = Controllers\LinksController::make();
        $form->of($document);
        $saved = $form->write(['target' => $target, 'field' => $field], null, ['document_id' => (int) $document['id']]);
        if ($saved['errors'] !== []) {
            throw new \RuntimeException($document['name'] . ': ' . json_encode($saved['errors'], JSON_UNESCAPED_UNICODE));
        }
    }

    private function file(int $document, string $name): array
    {
        $source = tempnam(sys_get_temp_dir(), 'demo');
        try {
            file_put_contents($source, $name . "\nDocumento de demonstração, sem valor legal.\n");

            return service('files')->store($source, sprintf('documento-%d.txt', $document), 'evidence_documents', $document, 'evidence.documents.view');
        } finally {
            unlink($source);
        }
    }
}
