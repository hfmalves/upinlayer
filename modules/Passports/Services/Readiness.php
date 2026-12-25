<?php

namespace Modules\Passports\Services;

use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Evidence\Services\Proofs;
use Modules\Passports\Models\SchemaFieldModel;
use Modules\Passports\Models\SchemaModel;
use Modules\Passports\Models\ScoreModel;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;

/** Compares each product with the schema of its category: what is missing, why, and who has to solve it. */
final class Readiness
{
    private const BLOCK = 200;

    public readonly ProductData $data;

    /** @var list<array> */
    private array $schemas;

    /** @var array<int, list<array>> */
    private array $fields = [];

    public function __construct()
    {
        $this->data = new ProductData();
        $this->schemas = model(SchemaModel::class, false)->where('status', 'active')->orderBy('id', 'DESC')->findAll();
        if ($this->schemas !== []) {
            $rows = model(SchemaFieldModel::class, false)->whereIn('schema_id', array_column($this->schemas, 'id'));
            foreach ($rows->orderBy('position')->orderBy('id')->findAll() as $row) {
                $this->fields[$row['schema_id']][] = $row;
            }
        }
    }

    /**
     * @param list<array> $products
     *
     * @return array<int, array{schema: array|null, score: int, blocking: int, warnings: int, gaps: list<array>, data: array}>
     */
    public function of(array $products): array
    {
        $ids = array_map(intval(...), array_column($products, 'id'));
        $data = $this->data->of($products);
        $materials = ProductData::materials($ids);
        $proofs = new Proofs(['product' => $ids, 'material' => array_merge([], ...array_values($materials))]);
        $asked = $this->asked($ids);
        $result = [];
        foreach ($products as $product) {
            $id = (int) $product['id'];
            $schema = $this->schema($product);
            $gaps = [];
            $counted = $right = 0;
            foreach ($schema ? $this->fields[$schema['id']] ?? [] : [] as $field) {
                $reason = $this->problem($field, $data[$id][$field['field']] ?? '', $proofs, $id, $materials[$id] ?? []);
                if ($field['level'] !== 'recommendation') {
                    $counted++;
                    $right += $reason === null ? 1 : 0;
                }
                if ($reason !== null) {
                    $gaps[] = [
                        'field' => $field['field'],
                        'level' => $field['level'],
                        'reason' => $reason,
                        'supplier' => $asked[$id][$field['field']] ?? null,
                    ];
                }
            }
            $levels = array_count_values(array_column($gaps, 'level'));
            $result[$id] = [
                'schema' => $schema,
                // Nothing to compare with is not the same as ready.
                'score' => $counted === 0 ? 0 : intdiv($right * 100, $counted),
                'blocking' => $levels['blocking'] ?? 0,
                'warnings' => $levels['warning'] ?? 0,
                'gaps' => $gaps,
                'data' => $data[$id],
            ];
        }

        return $result;
    }

    /** Fields of the schema of a product. @return list<array> */
    public function fields(array $schema): array
    {
        return $this->fields[$schema['id']] ?? [];
    }

    /** The one of the nearest category or, without any, the one for all products. */
    public function schema(array $product): ?array
    {
        foreach ([...$this->data->categories($product), null] as $category) {
            foreach ($this->schemas as $schema) {
                if ($schema['category_id'] === null ? $category === null : (int) $schema['category_id'] === $category) {
                    return $schema;
                }
            }
        }

        return null;
    }

    /** Checks all the products of the company and keeps the result. */
    public function refresh(): int
    {
        $last = $total = 0;
        do {
            $rows = model(ProductModel::class, false)->where(['id >' => $last, 'status !=' => 'archived'])->orderBy('id')->findAll(self::BLOCK);
            $this->keep($this->of($rows));
            $last = (int) (end($rows)['id'] ?? 0);
            $total += count($rows);
        } while (count($rows) === self::BLOCK);

        return $total;
    }

    public function keep(array $results): void
    {
        if ($results === []) {
            return;
        }
        $old = array_column(model(ScoreModel::class, false)->whereIn('product_id', array_keys($results))->findAll(), null, 'product_id');
        foreach ($results as $product => $result) {
            $row = [
                'schema_id' => $result['schema']['id'] ?? null,
                'score' => $result['score'],
                'blocking' => $result['blocking'],
                'warnings' => $result['warnings'],
            ];
            if (!isset($old[$product])) {
                model(ScoreModel::class, false)->insert(['product_id' => $product] + $row);
            } elseif (array_diff_assoc(array_map(strval(...), $row), array_map(strval(...), $old[$product])) !== []) {
                model(ScoreModel::class, false)->update($old[$product]['id'], $row);
            }
        }
    }

    private function problem(array $field, string|array $value, Proofs $proofs, int $product, array $materials): ?string
    {
        if ($value === '' || $value === []) {
            return 'missing';
        }
        if ($field['field'] === ProductData::COMPOSITION) {
            $parts = [];
            foreach ($value as $row) {
                $parts[$row['part']] = ($parts[$row['part']] ?? 0) + (float) ($row['percentage'] ?? 0);
            }
            foreach ($parts as $total) {
                if (abs($total - 100) > 0.01) {
                    return 'not_100';
                }
            }
        }
        if (!$field['needs_evidence']) {
            return null;
        }
        $state = $proofs->state('product', $product, $field['field']);
        // The composition is also proved by a certificate of every material.
        if ($state !== 'valid' && $field['field'] === ProductData::COMPOSITION && $materials !== []) {
            $states = array_unique(array_map(static fn (int $id): string => $proofs->state('material', $id), $materials));
            $state = $states === ['valid'] ? 'valid' : $state;
        }

        return $state === 'valid' ? null : 'proof_' . $state;
    }

    /** Suppliers who still have to answer about a field. @return array<int, array<string, string>> */
    private function asked(array $products): array
    {
        if ($products === [] || !service('modules')->isEnabled('requests')) {
            return [];
        }
        $items = model(ItemModel::class, false)->whereIn('product_id', $products)->whereIn('status', ['pending', 'returned'])->findAll();
        if ($items === []) {
            return [];
        }
        $requests = model(RequestModel::class, false)->where('status', 'sent')->whereIn('id', array_column($items, 'request_id'))->findAll();
        $requests = array_column($requests, 'supplier_id', 'id');
        $suppliers = $requests === []
            ? []
            : array_column(model(SupplierModel::class, false)->whereIn('id', $requests)->findAll(), 'legal_name', 'id');
        $asked = [];
        foreach ($items as $item) {
            if ($item['field'] !== null && isset($requests[$item['request_id']])) {
                $asked[$item['product_id']]['product.' . $item['field']] = $suppliers[$requests[$item['request_id']]] ?? '';
            }
        }

        return $asked;
    }
}
