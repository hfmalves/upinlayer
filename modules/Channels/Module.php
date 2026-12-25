<?php

namespace Modules\Channels;

use App\Modules\Module as BaseModule;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Services\Dashboard;
use Modules\Channels\Controllers\PricesController;
use Modules\Channels\Jobs\ImportScheduled;

/** Where the products come from and go to: files and APIs of suppliers, shops and marketplaces. */
class Module extends BaseModule
{
    public function key(): string
    {
        return 'channels';
    }

    public function name(): string
    {
        return lang('Channels.channels');
    }

    public function description(): string
    {
        return lang('Channels.module_description');
    }

    public function dashboard(): ?string
    {
        return Dashboard::class;
    }

    public function frequentJobs(): array
    {
        return [ImportScheduled::class];
    }

    public function setup(): array
    {
        return [
            $this->setupStep('channel', 'channels', 'channels.channels.create', 'bi-arrow-left-right', 55, ChannelModel::class),
        ];
    }

    public function search(): array
    {
        return [
            [
                'name' => lang('Channels.channels'),
                'icon' => 'bi-arrow-left-right',
                'permission' => 'channels.channels.view',
                'model' => ChannelModel::class,
                'columns' => ['name'],
                'url' => static fn (array $row): string => 'channels/' . $row['id'],
            ],
        ];
    }

    public function limits(): array
    {
        return [
            'channels' => ['name' => lang('Channels.channels'), 'icon' => 'bi-arrow-left-right', 'model' => ChannelModel::class],
        ];
    }

    public function help(): array
    {
        return [
            'import' => ['paths' => ['channels'], 'permission' => 'channels.channels.view', 'icon' => 'bi-box-arrow-in-down'],
            'erp' => ['paths' => ['channels'], 'permission' => 'channels.channels.view', 'icon' => 'bi-database'],
            'export' => ['paths' => ['channels'], 'permission' => 'channels.channels.view', 'icon' => 'bi-box-arrow-up'],
        ];
    }

    public function position(): int
    {
        return 20;
    }

    public function icon(): string
    {
        return 'bi-arrow-left-right';
    }

    public function requires(): array
    {
        return ['catalog'];
    }

    public function areas(): array
    {
        return ['channels' => lang('Channels.channels')];
    }

    public function menu(): array
    {
        return [
            [
                'path' => 'channels',
                'label' => lang('Channels.channels'),
                'permission' => 'channels.channels.view',
                'icon' => 'bi-arrow-left-right',
            ],
        ];
    }

    public function recordParts(): array
    {
        return ['catalog.products' => [PricesController::class]];
    }

    public function entities(): array
    {
        return [
            'channels' => lang('Channels.channels'),
            'channel_fields' => lang('Channels.fields'),
            'channel_names' => lang('Channels.names'),
            'channel_prices' => lang('Channels.prices'),
            'channel_products' => lang('Channels.product_codes'),
            'channel_variants' => lang('Channels.variant_codes'),
        ];
    }
}
