<?php

namespace Modules\Requests\Services;

use Modules\Catalog\Controllers\ProductsController;
use Modules\Catalog\Models\ProductModel;

/** Product fields that a supplier can fill in, and how an accepted answer reaches the product. */
final class Questions
{
    /** What identifies the product here is never decided by the supplier. */
    private const OURS = ['sku', 'status', 'groups', 'category_id'];

    private ?array $fields = null;

    /** @return array<string, array<string, mixed>> */
    public function fields(): array
    {
        return $this->fields ??= array_diff_key($this->form()->describe(), array_flip(self::OURS));
    }

    /** @return array<string, string> */
    public function titles(): array
    {
        return array_map(static fn (array $field): string => $field['title'], $this->fields());
    }

    /** Text of an answer: names instead of ids. */
    public function text(array $item): string
    {
        $options = $this->fields()[$item['field']]['options'] ?? [];

        return (string) ($options[$item['answer']] ?? $item['answer']);
    }

    /** Writes the answer in the product, with the checks of its form. @return list<string> What is wrong. */
    public function apply(array $item): array
    {
        $product = model(ProductModel::class, false)->find($item['product_id']);
        if (!$product) {
            return [lang('Catalog.not_found')];
        }
        $form = $this->form();
        $data = $form->dataOf($product);
        if (!array_key_exists($item['field'], $data)) {
            // The attribute no longer belongs to the groups of this product.
            return [lang('Requests.field_gone')];
        }

        return array_values($form->write([$item['field'] => (string) $item['answer']] + $data, (int) $product['id'])['errors']);
    }

    private function form(): ProductsController
    {
        $form = new ProductsController();
        $form->initController(service('request'), service('response'), service('logger'));

        return $form;
    }
}
