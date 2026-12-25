<?php

namespace App\Jobs;

use RuntimeException;

class SendEmail implements Job
{
    public function handle(array $payload): void
    {
        $sent = service('emailTemplate')->send(
            $payload['to'],
            $payload['slug'],
            $payload['data'],
            $payload['client_id'],
            $payload['locale'],
        );
        if (!$sent) {
            throw new RuntimeException('The mail server did not accept the email.');
        }
    }
}
