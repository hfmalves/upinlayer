<?php

namespace App\Services\Platform;

use App\Models\Clients\ClientsModel;
use App\Services\Jobs\EmailQueue;

/** Tells the active owners of a company something from the platform, by email and in the bell. */
class OwnerNotices
{
    /**
     * @param array $data Values of the email. The names of the owner and of the company are added here.
     * @param array{0: string, 1: array, 2: string} $bell Language key, its values and the icon.
     *
     * @return bool False when no owner could be reached.
     */
    public function send(array $company, string $slug, array $data, array $bell): bool
    {
        $clientId = (int) $company['id'];
        $reached = [];
        foreach (model(ClientsModel::class)->owners($clientId) as $owner) {
            if (!$owner['status']) {
                continue;
            }
            $values = ['user_name' => esc($owner['name']), 'company_name' => esc($company['name'])] + $data;
            try {
                if ((new EmailQueue())->send($owner['email'], $slug, $values, null, $this->locale($company))) {
                    $reached[] = (int) $owner['id'];
                }
            } catch (\Throwable $error) {
                log_message('error', 'Notice to an owner failed: {message}', ['message' => $error->getMessage()]);
            }
        }
        if ($reached === []) {
            return false;
        }
        [$message, $values, $icon] = $bell;
        service('tenantContext')->run(
            $clientId,
            static fn () => service('notifications')->notify(
                $reached,
                $message,
                $values,
                'settings/company/plan',
                $icon,
            ),
        );

        return true;
    }

    /** Language of the emails of the company. */
    public function locale(array $company): string
    {
        $locale = (string) ($company['locale'] ?? '');

        return in_array($locale, config(\Config\App::class)->supportedLocales, true)
            ? $locale
            : config(\Config\App::class)->defaultLocale;
    }
}
