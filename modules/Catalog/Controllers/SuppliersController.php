<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\OperatorModel;
use Modules\Catalog\Models\SupplierModel;

class SuppliersController extends RecordsController
{
    protected const AREA = 'suppliers';
    protected const MODEL = SupplierModel::class;
    protected const LABEL = 'legal_name';
    protected const USED_BY = [[OperatorModel::class, 'supplier_id']];

    protected function fields(): array
    {
        return [
            'code' => ['max' => 80, 'required' => true, 'unique' => true, 'list' => true],
            'legal_name' => ['max' => 255, 'required' => true, 'list' => true],
            ...$this->identity(),
            'contact_name' => ['max' => 150],
            'email' => ['max' => 254, 'rules' => ['valid_email'], 'list' => true],
            'phone' => ['max' => 16, 'rules' => ['regex_match[/\A\+[1-9]\d{6,14}\z/]'], 'help' => 'phone_help'],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['active', 'suspended', 'archived']),
                'required' => true,
                'default' => 'active',
                'list' => true,
            ],
            'address' => ['type' => 'textarea', 'max' => 1000, 'wide' => true],
        ];
    }
}
