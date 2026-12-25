<?php

namespace Modules\Api\Controllers;

use App\Controllers\BaseController;
use Modules\Api\Services\Mapping;
use Modules\Channels\Services\CatalogFields;

/** How to use the API, with the fields of this company. */
class DocsController extends BaseController
{
    public function index(): string
    {
        $mapping = Mapping::of(['channel_id' => null]);

        return view('Modules\Api\Views\docs', [
            'title' => lang('Api.docs'),
            'url' => rtrim(service('domains')->url('api/v1', service('tenantContext')->clientId()), '/'),
            'fields' => $mapping->fields,
            'all' => (new CatalogFields())->all(),
        ]);
    }
}
