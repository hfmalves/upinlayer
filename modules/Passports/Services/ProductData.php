<?php

namespace Modules\Passports\Services;

use Modules\Catalog\Controllers\ProductsController;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\FacilityModel;
use Modules\Catalog\Models\OperatorModel;
use Modules\Catalog\Models\ProductOperatorModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;
use Modules\Catalog\Services\Translations;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ComponentModel;
use Modules\Traceability\Models\MaterialModel;

/** Everything a passport can say about products, read together for a list of them. */
final class ProductData
{
    public const COMPOSITION = 'trace.composition';
    public const BATCHES = 'trace.batches';
    public const VARIANTS = 'catalog.variants';
    private const ROLES = ['manufacturer', 'importer', 'responsible_operator', 'distributor', 'brand'];

    private ProductsController $form;
    private ?array $described = null;
    private ?array $tree = null;

    public function __construct()
    {
        $this->form = new ProductsController();
        $this->form->initController(service('request'), service('response'), service('logger'));
    }

    /** @return array<string, string> Key => name of every field that a schema can ask for. */
    public function titles(): array
    {
        $titles = [];
        foreach ($this->described() as $name => $field) {
            $titles['product.' . $name] = $field['title'];
        }
        $titles[self::VARIANTS] = lang('Catalog.variants');
        foreach (self::ROLES as $role) {
            $titles['operator.' . $role] = lang('Catalog.role_' . $role);
        }

        return $titles + [self::COMPOSITION => lang('Traceability.components'), self::BATCHES => lang('Traceability.batches')];
    }

    /**
     * @param list<array> $products Rows of the catalogue
     *
     * @return array<int, array<string, string|list<array<string, string>>>> Product => key => text, or a list
     */
    public function of(array $products): array
    {
        $ids = array_map(intval(...), array_column($products, 'id'));
        if ($ids === []) {
            return [];
        }
        $data = array_fill_keys($ids, []);
        $locale = Translations::locale();
        foreach ($this->form->full($products) as $row) {
            foreach ($this->described() as $name => $field) {
                $value = $row[$name] ?? null;
                if ($locale !== null && !empty($field['translate'])) {
                    $value = $row["{$name}_{$locale}"] ?? $value;
                }
                // Dates and numbers stay as they are; what is chosen becomes a name.
                $data[(int) $row['id']]['product.' . $name] = Rules::text($field, $value === null ? null : (string) $value);
            }
        }
        foreach (model(VariantModel::class, false)->whereIn('product_id', $ids)->orderBy('sku')->findAll() as $row) {
            $data[$row['product_id']][self::VARIANTS][] = array_filter([
                'sku' => $row['sku'],
                'gtin' => $row['gtin'],
                'weight_kg' => Rules::text(['decimal' => true], $row['weight_kg']),
            ]);
        }
        $this->operators($data, $ids);
        $this->composition($data, $ids);
        $facilities = array_column(model(FacilityModel::class, false)->findAll(), null, 'id');
        foreach (model(BatchModel::class, false)->whereIn('product_id', $ids)->orderBy('code')->findAll() as $row) {
            $facility = $facilities[$row['facility_id']] ?? [];
            $data[$row['product_id']][self::BATCHES][] = array_filter([
                'code' => $row['code'],
                'produced_at' => $row['produced_at'],
                'facility' => $facility['name'] ?? null,
                'country' => $facility['country_code'] ?? null,
            ]);
        }

        return $data;
    }

    /** From the category of a product up to the first level. @return list<int> */
    public function categories(array $product): array
    {
        $this->tree ??= model(CategoryModel::class, false)->tree();

        return array_reverse($this->tree[$product['category_id']]['ids'] ?? []);
    }

    /** Materials of each product, to find their proofs. @return array<int, list<int>> */
    public static function materials(array $products): array
    {
        $materials = [];
        foreach ($products === [] ? [] : model(ComponentModel::class, false)->whereIn('product_id', $products)->findAll() as $row) {
            $materials[$row['product_id']][] = (int) $row['material_id'];
        }

        return $materials;
    }

    private function operators(array &$data, array $ids): void
    {
        $links = model(ProductOperatorModel::class, false)->whereIn('product_id', $ids)->orderBy('id')->findAll();
        $operators = $links === []
            ? []
            : array_column(model(OperatorModel::class, false)->whereIn('id', array_column($links, 'operator_id'))->findAll(), null, 'id');
        foreach ($links as $link) {
            $operator = $operators[$link['operator_id']];
            $data[$link['product_id']]['operator.' . $link['role_type']][] = array_filter([
                'name' => $operator['legal_name'],
                'country' => $operator['country_code'],
                'tax_id' => $operator['tax_id'],
                'gln' => $operator['gln'],
                'eori' => $operator['eori'],
                'address' => $operator['address'],
                'contact' => $operator['contact_uri'] ?? $operator['contact_email'],
            ]);
        }
    }

    private function composition(array &$data, array $ids): void
    {
        $rows = model(ComponentModel::class, false)->whereIn('product_id', $ids)->orderBy('part')->orderBy('percentage', 'DESC')->findAll();
        $materials = $rows === []
            ? []
            : array_column(model(MaterialModel::class, false)->whereIn('id', array_column($rows, 'material_id'))->findAll(), null, 'id');
        foreach ($rows as $row) {
            $material = $materials[$row['material_id']];
            $data[$row['product_id']][self::COMPOSITION][] = array_filter([
                'part' => $row['part'],
                'material' => $material['name'],
                'percentage' => Rules::text(['decimal' => true], $row['percentage']),
                'country' => $material['country_code'],
                'recycled_percent' => Rules::text(['decimal' => true], $material['recycled_percent']),
            ], static fn (?string $value): bool => $value !== null && $value !== '');
        }
    }

    private function described(): array
    {
        return $this->described ??= $this->form->facts();
    }
}
