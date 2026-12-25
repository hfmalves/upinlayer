<?php

namespace App\Controllers\Settings;

use App\Controllers\BaseController;
use App\Services\VanillaNavigation;

final class SettingsController extends BaseController
{
    public function index(): string
    {
        // Same areas, permissions and counts as the side menu.
        $areas = [];
        foreach ((new VanillaNavigation())->context()['vanillaLinks'] as $link) {
            if (!str_starts_with($link['path'], 'settings/')) {
                continue;
            }
            $areas[] = [
                'icon' => $link['icon'],
                'url' => site_url($link['path']),
                'title' => $link['label'],
                'description' => lang('Admin/SettingsNavigation.help_' . $link['key']),
                'count' => $link['count'],
            ];
        }

        return view('settings/index', ['areas' => $areas, 'title' => lang('Admin/SettingsNavigation.title')]);
    }
}
