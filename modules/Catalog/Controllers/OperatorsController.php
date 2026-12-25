<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\FacilityModel;
use Modules\Catalog\Models\OperatorModel;
use Modules\Catalog\Models\ProductOperatorModel;
use Modules\Catalog\Models\SupplierModel;

/** Manufacturers, importers and others with a legal role in a product. */
class OperatorsController extends RecordsController
{
    protected const AREA = 'operators';
    protected const MODEL = OperatorModel::class;
    protected const LABEL = 'legal_name';
    protected const USED_BY = [[FacilityModel::class, 'operator_id'], [ProductOperatorModel::class, 'operator_id']];

    protected function fields(): array
    {
        return [
            'legal_name' => ['max' => 255, 'required' => true, 'list' => true],
            ...$this->identity(),
            'supplier_id' => [
                'type' => 'select',
                'model' => SupplierModel::class,
                'options' => $this->choices(SupplierModel::class, 'legal_name'),
                'list' => true,
            ],
            'contact_email' => ['max' => 254, 'rules' => ['valid_email'], 'list' => true],
            'contact_uri' => ['max' => 1024, 'rules' => ['valid_url_strict[http,https]']],
            'address' => ['type' => 'textarea', 'max' => 1000, 'wide' => true],
        ];
    }
}
