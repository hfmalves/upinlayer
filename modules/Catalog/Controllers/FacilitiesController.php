<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\FacilityModel;
use Modules\Catalog\Models\OperatorModel;
use Modules\Catalog\Rules;

/** Factories and other places where something is made or stored. */
class FacilitiesController extends RecordsController
{
    protected const AREA = 'facilities';
    protected const MODEL = FacilityModel::class;

    protected function fields(): array
    {
        return [
            'name' => ['max' => 255, 'required' => true, 'list' => true],
            'operator_id' => [
                'type' => 'select',
                'model' => OperatorModel::class,
                'options' => $this->choices(OperatorModel::class, 'legal_name'),
                'required' => true,
                'list' => true,
            ],
            'country_code' => [
                'type' => 'select',
                'options' => Rules::countries(),
                'required' => true,
                'list' => true,
            ],
            'process_type' => ['max' => 80, 'list' => true],
            'identifier_scheme' => ['max' => 64],
            'facility_identifier' => ['max' => 150, 'list' => true],
            'address' => ['type' => 'textarea', 'max' => 1000, 'wide' => true],
        ];
    }
}
