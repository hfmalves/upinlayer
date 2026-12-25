<?php

namespace Modules\Channels\Controllers;

use Modules\Catalog\Models\ProductModel;
use Modules\Channels\Models\ProductCodeModel;

class ProductCodesController extends CodesController
{
    protected const AREA = 'product_codes';
    protected const PATH = 'products';
    protected const MODEL = ProductCodeModel::class;
    protected const COLUMN = 'product_id';
    protected const RECORDS = ProductModel::class;
}
