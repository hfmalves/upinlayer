<?php

namespace Modules\Channels\Controllers;

use Modules\Catalog\Models\VariantModel;
use Modules\Channels\Models\VariantCodeModel;

class VariantCodesController extends CodesController
{
    protected const AREA = 'variant_codes';
    protected const PATH = 'variants';
    protected const MODEL = VariantCodeModel::class;
    protected const COLUMN = 'variant_id';
    protected const RECORDS = VariantModel::class;
}
