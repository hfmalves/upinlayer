<?php

if (!function_exists('platform_date')) {
    /** Date in the format of the current language. */
    function platform_date(?string $value, bool $time = false, ?string $locale = null): string
    {
        if (!$value) {
            return '—';
        }
        $format = ['en' => 'm/d/Y', 'ch' => 'Y/m/d'][$locale ?? service('request')->getLocale()] ?? 'd/m/Y';

        return date($format . ($time ? ' H:i' : ''), strtotime($value));
    }
}

if (!function_exists('platform_money')) {
    /** Amount in the format of the language, which is the current one unless given. */
    function platform_money(mixed $value, ?string $currency, ?string $locale = null): string
    {
        $english = ($locale ?? service('request')->getLocale()) === 'en';

        return number_format((float) $value, 2, $english ? '.' : ',', $english ? ',' : '.') . ' ' . ($currency ?: 'EUR');
    }
}

if (!function_exists('platform_links')) {
    /** Pages of the platform area, for its menu and the search. @return list<array{0: string, 1: string, 2: string, 3: bool}> Address, icon, name and whether it is the current one */
    function platform_links(): array
    {
        $path = trim(service('request')->getUri()->getPath(), '/');

        return [
            ['admin', 'bi-buildings', lang('Platform.companies'), $path === 'admin' || str_starts_with($path, 'admin/companies')],
            ['admin/plan-requests', 'bi-arrow-left-right', lang('Platform.plan_requests'), $path === 'admin/plan-requests'],
            ['admin/plans', 'bi-boxes', lang('Platform.plans'), str_starts_with($path, 'admin/plans')],
            ['admin/admins', 'bi-person-gear', lang('Admins.title'), $path === 'admin/admins'],
            ['admin/backups', 'bi-cloud-check', lang('Backups.title'), $path === 'admin/backups'],
            ['admin/legal', 'bi-file-earmark-text', lang('Legal.title'), str_starts_with($path, 'admin/legal')],
            ['admin/jobs', 'bi-gear-wide-connected', lang('Jobs.title'), $path === 'admin/jobs'],
            ['admin/audit', 'bi-clock-history', lang('Audit.title'), $path === 'admin/audit'],
        ];
    }
}

if (!function_exists('platform_storage')) {
    /** Limit of a plan, in megabytes, as people read it. Zero has no limit. */
    function platform_storage(int $megabytes): string
    {
        if ($megabytes <= 0) {
            return lang('Billing.unlimited');
        }
        if ($megabytes < 1024) {
            return $megabytes . ' MB';
        }
        $point = service('request')->getLocale() === 'en' ? '.' : ',';

        return preg_replace('~[.,]0$~', '', number_format($megabytes / 1024, 1, $point, '')) . ' GB';
    }
}
