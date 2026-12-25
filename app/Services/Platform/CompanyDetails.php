<?php

namespace App\Services\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Settings\Company\SettingsCompanyModel;

/**
 * Details of a company, the same in the platform and in its own settings. Both tables have them, so whoever
 * saves on one side writes them on the other.
 */
class CompanyDetails
{
    /** Column of clients => column of settings_company. */
    private const SHARED = [
        'name' => 'company_name',
        'vat_number' => 'tax_number',
        'email' => 'email',
        'phone' => 'phone',
        'address' => 'address',
        'postal_code' => 'postal_code',
        'city' => 'city',
        'country' => 'country',
    ];
    public const LANGUAGES = [
        'pt-PT' => 'Português',
        'en-GB' => 'English',
        'es-ES' => 'Español',
        'fr-FR' => 'Français',
        'it-IT' => 'Italiano',
        'zh-CN' => '中文',
    ];
    public const TIMEZONES = ['Europe/Lisbon', 'Atlantic/Madeira', 'Atlantic/Azores'];
    public const CURRENCIES = ['EUR', 'USD', 'GBP'];
    public const ACTIVITY_CODE_RULE = 'permit_empty|max_length[20]|regex_match[/\A[A-Za-z0-9][A-Za-z0-9 .\-]*\z/]';

    /** The company with the values of its settings. A value that only one side has is not lost. */
    public function complete(array $company, array $settings): array
    {
        foreach (self::SHARED as $field => $column) {
            $company[$field] = ($settings[$column] ?? '') ?: ($company[$field] ?? '');
        }
        $company['trade_name'] = $settings['trade_name'] ?? '';
        $company['language'] = ($settings['language'] ?? '') ?: 'pt-PT';
        $company['timezone'] = ($settings['timezone'] ?? '') ?: self::TIMEZONES[0];
        $company['currency_code'] = ($settings['currency_code'] ?? '') ?: self::CURRENCIES[0];

        return $company;
    }

    /**
     * After the platform saved the company.
     *
     * @param array $data Values by column of clients.
     * @param array $own Values that only the settings have.
     */
    public function copyToSettings(int $clientId, array $data, array $own = []): void
    {
        foreach (self::SHARED as $field => $column) {
            if (array_key_exists($field, $data)) {
                $own[$column] = $data[$field] === '' ? null : $data[$field];
            }
        }
        $settings = model(SettingsCompanyModel::class)->forTenant($clientId);
        $current = $settings->first();
        $saved = $current ? $settings->update((int) $current['id'], $own) : $settings->insert($own);
        if ($saved === false) {
            throw new \RuntimeException('Company settings were not saved.');
        }
    }

    /** After the company saved its settings. The name and the tax number belong to the platform. */
    public function copyToCompany(int $clientId, array $settings, ?string $activityCode = null): void
    {
        $data = [];
        foreach (array_diff(self::SHARED, ['company_name', 'tax_number']) as $field => $column) {
            $data[$field] = $settings[$column] ?? null;
        }
        // The only one of these columns that cannot be null.
        $data['country'] = (string) $data['country'];
        $clients = model(ClientsModel::class);
        $before = $clients->find($clientId);
        if ($activityCode !== null) {
            $data['activity_code'] = $activityCode === '' ? null : $activityCode;
        }
        if (!$clients->update($clientId, $data)) {
            throw new \RuntimeException('Company was not saved.');
        }
        // The other changes are already in the log, as changes of the settings.
        $changes = service('audit')->diff($before, array_intersect_key($data, ['activity_code' => true]));
        if ($changes) {
            service('audit')->record('update', 'clients', $clientId, $changes, $before['name'], $clientId);
        }
    }
}
