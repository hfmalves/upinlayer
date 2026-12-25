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
