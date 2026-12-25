<?php

if (!function_exists('brand')) {
    /** Product name, logo and colours. See Config\Brand. */
    function brand(): \Config\Brand
    {
        return config(\Config\Brand::class);
    }
}

if (!function_exists('brand_attributes')) {
    /** Theme colours for the <html> element, used until the appearance script runs. */
    function brand_attributes(): string
    {
        $brand = brand();
        $primary =
            $brand->primary !== 'auto'
                ? $brand->primary
                : ($brand->palette === 'white'
                    ? $brand->accent
                    : $brand->palette);
        $result = '';
        foreach (
            [
                'palette' => $brand->palette,
                'primary' => $primary,
                'accent' => $brand->accent,
                'finish' => $brand->finish,
            ] as $key => $value
        ) {
            $result .= ' data-' . $key . '="' . esc($value, 'attr') . '"';
        }

        return $result;
    }
}

if (!function_exists('company_logo_url')) {
    /** Address of the image saved in the company settings, or empty when there is none. */
    function company_logo_url(?string $logo): string
    {
        if (!$logo) {
            return '';
        }
        if (
            filter_var($logo, FILTER_VALIDATE_URL) &&
            in_array(strtolower((string) parse_url($logo, PHP_URL_SCHEME)), ['http', 'https'], true)
        ) {
            return $logo;
        }
        $path = ltrim($logo, '/');

        return str_starts_with($path, 'uploads/') && !str_contains($path, '..') ? base_url($path) : '';
    }
}

if (!function_exists('sign_in_brand')) {
    /**
     * Name and logo of the sign-in pages: those of the company in its own address, or of the product.
     *
     * @return array{name: string, logo: string}
     */
    function sign_in_brand(): array
    {
        $brand = ['name' => brand()->name, 'logo' => base_url(brand()->logo)];
        $company = service('domains')->current();
        if ($company === null) {
            return $brand;
        }
        $settings = model(\App\Models\Settings\Company\SettingsCompanyModel::class)
            ->forTenant($company['client_id'])
            ->first();

        return [
            'name' => ($settings['trade_name'] ?? '') ?: $company['name'],
            'logo' => company_logo_url($settings['logo'] ?? null) ?: $brand['logo'],
        ];
    }
}
