<?php

namespace Modules\Traceability\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Catalog\Database\Seeds\WritesRecords;
use Modules\Catalog\Models\FacilityModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Traceability\Controllers;
use Modules\Traceability\Models;

/** Materials, composition, batches and pieces of the first sample products. */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    private const PRODUCTS = 8;
    private const PIECES = 4;

    protected function company(int $id, string $slug): void
    {
        $products = model(ProductModel::class, false)->orderBy('id')->findAll(self::PRODUCTS);
        $suppliers = array_column(model(SupplierModel::class, false)->orderBy('id')->findAll(), 'id');
        $facilities = array_column(model(FacilityModel::class, false)->orderBy('id')->findAll(), 'id');
        if ($products === [] || $suppliers === [] || $facilities === []) {
            return;
        }
        $data = $slug === 'demo-lisboa' ? $this->clothing() : $this->drinks();
        $materials = [];
        foreach ($data['materials'] as $position => [$code, $name, $type, $country, $recycled]) {
            $materials[$code] = $this->record(Controllers\MaterialsController::class, Models\MaterialModel::class, ['code' => $code], [
                'name' => $name,
                'type' => $type,
                'supplier_id' => $suppliers[$position % count($suppliers)],
                'country_code' => $country,
                'recycled_percent' => $recycled,
                'status' => 'active',
                'description' => 'Material de demonstração.',
            ]);
        }
        foreach ($products as $position => $product) {
            foreach ($data['parts'][$position % count($data['parts'])] as [$part, $code, $percentage]) {
                $this->record(
                    Controllers\ComponentsController::class,
                    Models\ComponentModel::class,
                    ['part' => $part, 'material_id' => $materials[$code]],
                    ['percentage' => $percentage],
                    ['product_id' => $product],
                );
            }
            $this->batch($product, $position, $facilities, array_values($materials));
        }
    }

    private function batch(array $product, int $position, array $facilities, array $materials): void
    {
        $code = 'L27-' . $product['sku'];
        $id = $this->record(Controllers\BatchesController::class, Models\BatchModel::class, ['code' => $code], [
            'product_id' => $product['id'],
            'facility_id' => $facilities[$position % count($facilities)],
            'produced_at' => sprintf('2027-01-%02d', $position + 5),
            'quantity' => 100 + $position * 50,
            'status' => ['open', 'closed', 'closed', 'recalled'][$position % 4],
            'description' => 'Lote de demonstração.',
        ]);
        $batch = model(Models\BatchModel::class, false)->find($id);
        foreach ([$position, $position + 1] as $order => $at) {
            $this->record(
                Controllers\BatchMaterialsController::class,
                Models\BatchMaterialModel::class,
                ['material_id' => $materials[$at % count($materials)], 'supplier_batch' => sprintf('FORN-%03d-%d', $position + 1, $order + 1)],
                ['quantity' => 25.5 + $position],
                ['batch_id' => $batch],
            );
        }
        $variants = array_column(model(VariantModel::class, false)->where('product_id', $product['id'])->orderBy('id')->findAll(), 'id');
        foreach (['produced', 'sold', 'returned', 'recycled'] as $order => $status) {
            $this->record(
                Controllers\ItemsController::class,
                Models\ItemModel::class,
                ['serial' => sprintf('%s-%06d', $code, $order + 1)],
                [
                    'variant_id' => $variants === [] ? '' : $variants[$order % count($variants)],
                    // Its own range, away from the tags of products and variants.
                    'rfid' => sprintf('3035%020X', $id * self::PIECES + $order),
                    'status' => $status,
                ],
                ['batch_id' => $batch],
            );
        }
    }

    private function clothing(): array
    {
        return [
            'materials' => [
                ['MAT-ALG', 'Algodão', 'raw', 'PT', '0'],
                ['MAT-ALB', 'Algodão orgânico', 'raw', 'TR', '0'],
                ['MAT-POL', 'Poliéster reciclado', 'raw', 'ES', '100'],
                ['MAT-ELA', 'Elastano', 'raw', 'CN', '0'],
                ['MAT-BOT', 'Botões de corozo', 'component', 'IT', '0'],
                ['MAT-SAC', 'Saco de papel', 'packaging', 'PT', '80'],
                ['MAT-TIN', 'Tinta reativa', 'chemical', 'PT', ''],
            ],
            'parts' => [
                [['Corpo', 'MAT-ALG', '100']],
                [['Corpo', 'MAT-ALB', '100'], ['Embalagem', 'MAT-SAC', '100']],
                [['Corpo', 'MAT-ALG', '98'], ['Corpo', 'MAT-ELA', '2'], ['Botões', 'MAT-BOT', '100']],
                [['Corpo', 'MAT-ALG', '80'], ['Corpo', 'MAT-POL', '20']],
            ],
        ];
    }

    private function drinks(): array
    {
        return [
            'materials' => [
                ['MAT-UVA', 'Uva', 'raw', 'PT', '0'],
                ['MAT-CEV', 'Cevada', 'raw', 'ES', '0'],
                ['MAT-VID', 'Vidro', 'packaging', 'PT', '60'],
                ['MAT-ROL', 'Rolha de cortiça', 'component', 'PT', '0'],
                ['MAT-CAR', 'Caixa de cartão', 'packaging', 'PT', '90'],
                ['MAT-SUL', 'Sulfitos', 'chemical', 'FR', ''],
            ],
            'parts' => [
                [['Garrafa', 'MAT-VID', '100'], ['Rolha', 'MAT-ROL', '100']],
                [['Garrafa', 'MAT-VID', '100'], ['Caixa', 'MAT-CAR', '100']],
            ],
        ];
    }
}
