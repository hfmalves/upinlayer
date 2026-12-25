<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;

/** TenantModel limits every query to the current company. */
class ProductModel extends TenantModel
{
    protected $table = 'catalog_products';
    protected $returnType = 'array';
    protected $allowedFields = [
        'category_id',
        'sku',
        'rfid',
        'name',
        'model_identifier',
        'brand',
        'espr_category',
        'pefcr_category',
        'hs_code',
        'cn_code',
        'taric_code',
        'description',
        'status',
        'status_id',
        'cost_price',
        'price',
        'currency',
    ];
    protected $useTimestamps = true;

    /** @return list<int> Groups of attributes of a product: its own and the ones of its category. */
    public function groups(array $product): array
    {
        $own = model(ProductGroupModel::class, false)->where('product_id', $product['id'])->findAll();
        $category = $product['category_id'] ? model(CategoryModel::class, false)->tree()[$product['category_id']]['groups'] : [];

        return [...array_map(intval(...), array_column($own, 'group_id')), ...$category];
    }
}
