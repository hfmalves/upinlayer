<?php

namespace Modules\Channels\Services;

/** Talks to the API of a channel, with its key. */
final class Connection
{
    public function __construct(private readonly array $channel)
    {
    }

    public function receive(): string
    {
        return service('channelHttp')->send('GET', (string) $this->channel['import_url'], ["Accept: {$this->type()}", ...$this->key()]);
    }

    public function deliver(string $content): void
    {
        $headers = ["Content-Type: {$this->type()}", ...$this->key()];
        service('channelHttp')->send('POST', (string) $this->channel['export_url'], $headers, $content);
    }

    private function type(): string
    {
        return $this->channel['connection'] === 'api_json' ? 'application/json' : 'application/xml';
    }

    /** @return list<string> */
    private function key(): array
    {
        if ($this->channel['auth'] === 'none') {
            return [];
        }
        try {
            $secret = service('encrypter')->decrypt((string) base64_decode((string) $this->channel['secret'], true));
        } catch (\Throwable) {
            throw new ChannelException(lang('Channels.secret_needed'));
        }

        return [
            match ($this->channel['auth']) {
                'bearer' => 'Authorization: Bearer ' . $secret,
                'basic' => 'Authorization: Basic ' . base64_encode($secret),
                'header' => $this->channel['auth_name'] . ': ' . $secret,
            },
        ];
    }
}
