<?php

namespace Modules\Passports\Models;

use App\Models\TenantModel;

/** Size and content of a label. TenantModel limits every query to the current company. */
class LabelModel extends TenantModel
{
    protected $table = 'passport_labels';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'paper',
        'width',
        'height',
        'margin_top',
        'margin_left',
        'gap_x',
        'gap_y',
        'qr_size',
        'font_size',
        'show_name',
        'show_sku',
        'show_batch',
        'show_price',
        'show_company',
        'text',
    ];
    protected $useTimestamps = true;
}
