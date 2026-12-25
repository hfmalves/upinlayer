<?php

namespace Modules\Passports\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Catalog\Database\Seeds\WritesRecords;
use Modules\Catalog\Models\ProductModel;
use Modules\Passports\Controllers;
use Modules\Passports\Models;
use Modules\Passports\Services\PassportContent;
use Modules\Passports\Services\Readiness;
use Modules\Passports\Services\Registry\Submissions;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;

/** Rules, readiness and passports in every situation, for a product, a batch and a piece. */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    private const SCHEMA = 'Passaporte base (demonstração)';

    protected function company(int $id, string $slug): void
    {
        $this->record(Controllers\LabelsController::class, Models\LabelModel::class, ['name' => 'Etiqueta da marca (demonstração)'], [
            'paper' => 'roll', 'width' => '60', 'height' => '40', 'qr_size' => '30', 'font_size' => '8', 'show_name' => '1', 'show_sku' => '1',
            'show_batch' => '1', 'show_price' => '1', 'show_company' => '1', 'text' => 'Leia o código para ver o passaporte.',
        ]);
        $this->schema();
        (new Readiness())->refresh();
        $products = array_column(model(ProductModel::class, false)->where('status', 'active')->orderBy('id')->findAll(5), 'id');
        $user = $this->db->table('users')->where(['client_id' => $id, 'deleted_at' => null])->orderBy('id')->get(1)->getRowArray()['id'] ?? null;
        foreach (['published', 'approved', 'review', 'draft', 'withdrawn'] as $position => $status) {
            if (!isset($products[$position])) {
                return;
            }
            $batch = $position === 1 || $position === 2
                ? model(BatchModel::class, false)->where('product_id', $products[$position])->orderBy('id')->first()
                : null;
            $piece = $batch && $position === 2 ? model(ItemModel::class, false)->where('batch_id', $batch['id'])->orderBy('id')->first() : null;
            $this->passport((int) $products[$position], $batch, $piece, $status, $user);
        }
    }

    private function schema(): void
    {
        if (model(Models\SchemaModel::class, false)->where('name', self::SCHEMA)->countAllResults() > 0) {
            return;
        }
        $id = $this->record(Controllers\SchemasController::class, Models\SchemaModel::class, ['name' => self::SCHEMA], [
            'valid_from' => date('Y-m-d'),
            'legal_source' => 'Exemplo inventado: confirme os requisitos na lei aplicável.',
            'description' => 'Regras de demonstração.',
        ]);
        $schema = model(Models\SchemaModel::class, false)->find($id);
        $fields = [
            ['product.name', 'blocking', 0, 'public'],
            ['product.brand', 'blocking', 0, 'public'],
            ['product.description', 'warning', 0, 'public'],
            ['trace.composition', 'warning', 1, 'public'],
            ['catalog.variants', 'recommendation', 0, 'public'],
            ['operator.manufacturer', 'warning', 0, 'restricted'],
        ];
        foreach ($fields as $position => [$field, $level, $evidence, $access]) {
            $this->record(Controllers\SchemaFieldsController::class, Models\SchemaFieldModel::class, ['field' => $field], [
                'level' => $level,
                'needs_evidence' => $evidence,
                'access' => $access,
                'position' => $position,
            ], ['schema_id' => $schema]);
        }
        model(Models\SchemaModel::class, false)->update($id, ['status' => 'active']);
    }

    /** The same steps of the pages, without the messages to the users. */
    private function passport(int $product, ?array $batch, ?array $piece, string $status, ?string $user): void
    {
        $subject = $piece ? "item:{$piece['id']}" : ($batch ? "batch:{$batch['id']}" : "model:{$product}");
        if (model(Models\PassportModel::class, false)->where('subject', $subject)->countAllResults() > 0) {
            return;
        }
        $id = $this->record(Controllers\PassportsController::class, Models\PassportModel::class, ['subject' => $subject], [
            'product_id' => $product,
            'batch_id' => $batch['id'] ?? '',
            'serial' => $piece['serial'] ?? '',
        ]);
        $passport = model(Models\PassportModel::class, false)->find($id);
        $content = PassportContent::of($passport);
        // Someone changed the rules or the product: it stays as a draft.
        if ($status === 'draft' || $content['schema'] === null || $content['blocking'] > 0) {
            return;
        }
        $changes = ['status' => $status, 'submitted_by' => $user];
        if ($status !== 'review') {
            $public = $status !== 'approved';
            $now = date('Y-m-d H:i:s');
            model(Models\VersionModel::class, false)->insert([
                'passport_id' => $id,
                'version' => 1,
                'schema_id' => $content['schema']['id'],
                'payload' => PassportContent::encode($content['payload']),
                'checksum' => $content['checksum'],
                'approved_by' => $user,
                'approved_at' => $now,
                'published_by' => $public ? $user : null,
                'published_at' => $public ? $now : null,
            ]);
            $changes += $public ? ['current_version' => 1] : [];
        }
        model(Models\PassportModel::class, false)->update($id, $changes);
        $registry = new Submissions();
        // Samples never reach a real registry.
        if (isset($changes['current_version']) && $registry->isSimulated()) {
            $registry->send($registry->prepare(model(Models\PassportModel::class, false)->find($id)));
        }
    }
}
