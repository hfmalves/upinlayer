<?php

namespace Modules\Api;

use App\Modules\Module as BaseModule;

/** Lets other systems read and send products, with a key of the company. */
class Module extends BaseModule
{
    public function key(): string
    {
        return 'api';
    }

    public function name(): string
    {
        return lang('Api.api');
    }

    public function description(): string
    {
        return lang('Api.module_description');
    }

    public function help(): array
    {
        return [
            'keys' => ['paths' => ['api/keys', 'api/docs'], 'permission' => 'api.keys.view', 'icon' => 'bi-braces'],
        ];
    }

    public function position(): int
    {
        // Always the last one, right before the settings.
        return 900;
    }

    public function icon(): string
    {
        return 'bi-braces';
    }

    public function requires(): array
    {
        return ['catalog', 'channels'];
    }

    public function areas(): array
    {
        return ['keys' => lang('Api.keys')];
    }

    public function menu(): array
    {
        return [
            ['path' => 'api/keys', 'label' => lang('Api.keys'), 'permission' => 'api.keys.view', 'icon' => 'bi-key'],
            ['path' => 'api/docs', 'label' => lang('Api.docs'), 'permission' => 'api.keys.view', 'icon' => 'bi-book'],
        ];
    }

    public function entities(): array
    {
        return ['api_keys' => lang('Api.keys')];
    }
}
