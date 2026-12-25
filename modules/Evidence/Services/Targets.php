<?php

namespace Modules\Evidence\Services;

use Modules\Catalog\Controllers\ProductsController;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\MaterialModel;

/** Records that a document can prove, and the fields of a product. */
final class Targets
{
    /** Letter used in the forms => type, model and column with the name. */
    private const TYPES = [
        'p' => ['product', ProductModel::class, 'name'],
        'm' => ['material', MaterialModel::class, 'name'],
        's' => ['supplier', SupplierModel::class, 'legal_name'],
        'b' => ['batch', BatchModel::class, 'code'],
    ];

    /** @return array<string, string> "p12" => "Product · Name" */
    public static function options(): array
    {
        $options = [];
        foreach (self::TYPES as $letter => [$type, $model, $label]) {
            foreach (model($model, false)->select("id, {$label}")->orderBy($label)->findAll() as $row) {
                $options[$letter . $row['id']] = lang('Evidence.target_' . $type) . ' · ' . $row[$label];
            }
        }

        return $options;
    }

    public static function key(string $type, int|string $id): string
    {
        foreach (self::TYPES as $letter => [$name]) {
            if ($name === $type) {
                return $letter . $id;
            }
        }

        return '';
    }

    /** @return array{target_type: string, target_id: int} */
    public static function columns(string $key): array
    {
        return ['target_type' => self::TYPES[$key[0]][0], 'target_id' => (int) substr($key, 1)];
    }

    /** @return array<string, string> Fields of a product that can have their own proof. */
    public static function fields(): array
    {
        $products = new ProductsController();
        $products->initController(service('request'), service('response'), service('logger'));
        $fields = [];
        foreach ($products->describe() as $name => $field) {
            if (!in_array($name, ['groups', 'status'], true)) {
                $fields['product.' . $name] = $field['title'];
            }
        }

        return $fields + ['trace.composition' => lang('Traceability.components')];
    }
}
