<?php

namespace Modules\Requests;

use App\Modules\Module as BaseModule;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Jobs\RemindSuppliers;
use Modules\Requests\Services\Dashboard;

/** Asks the suppliers for data and documents, through a link that needs no account. */
class Module extends BaseModule
{
    public function key(): string
    {
        return 'requests';
    }

    public function name(): string
    {
        return lang('Requests.requests');
    }

    public function description(): string
    {
        return lang('Requests.module_description');
    }

    public function dashboard(): ?string
    {
        return Dashboard::class;
    }

    public function setup(): array
    {
        return [
            $this->setupStep('request', 'requests', 'requests.requests.create', 'bi-send', 75, RequestModel::class),
        ];
    }

    public function search(): array
    {
        return [
            [
                'name' => lang('Requests.requests'),
                'icon' => 'bi-send',
                'permission' => 'requests.requests.view',
                'model' => RequestModel::class,
                'columns' => ['title', 'email'],
                'url' => static fn (array $row): string => 'requests/' . $row['id'],
            ],
        ];
    }

    public function help(): array
    {
        return [
            'requests' => ['paths' => ['requests'], 'permission' => 'requests.requests.view', 'icon' => 'bi-send'],
        ];
    }

    public function position(): int
    {
        return 50;
    }

    public function icon(): string
    {
        return 'bi-send';
    }

    public function requires(): array
    {
        return ['catalog', 'traceability', 'evidence'];
    }

    public function areas(): array
    {
        return ['requests' => lang('Requests.requests')];
    }

    public function menu(): array
    {
        return [
            ['path' => 'requests', 'label' => lang('Requests.requests'), 'permission' => 'requests.requests.view', 'icon' => 'bi-send'],
        ];
    }

    public function dailyJobs(): array
    {
        return [RemindSuppliers::class];
    }

    public function entities(): array
    {
        return ['supplier_requests' => lang('Requests.requests'), 'supplier_request_items' => lang('Requests.items')];
    }
}
