<?php

namespace App\Services\Jobs;

use App\Jobs\SendEmail;

/**
 * Leaves an email for the worker, so that the page does not wait for the mail server.
 *
 * Without an active worker it is sent at once. Sign-in codes do not use this: whoever asks is waiting for them.
 */
class EmailQueue
{
    /** @return bool Whether it was queued or sent. */
    public function send(
        string $to,
        string $slug,
        array $data = [],
        ?int $clientId = null,
        ?string $locale = null,
    ): bool {
        $locale ??= service('request')->getLocale();
        if (service('jobs')->isReady()) {
            service('jobs')->dispatch(
                SendEmail::class,
                ['to' => $to, 'slug' => $slug, 'data' => $data, 'client_id' => $clientId, 'locale' => $locale],
                $clientId,
            );

            return true;
        }

        return (bool) service('emailTemplate')->send($to, $slug, $data, $clientId, $locale);
    }
}
