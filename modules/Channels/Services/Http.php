<?php

namespace Modules\Channels\Services;

/**
 * Requests to addresses written by the users. Only https and public addresses, so nobody reaches the internal network
 * of the server through a channel.
 */
class Http
{
    private const TIMEOUT = 60;

    /** @param list<string> $headers */
    public function send(string $method, string $url, array $headers = [], ?string $body = null): string
    {
        $parts = parse_url($url);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user'])) {
            throw new ChannelException(lang('Channels.bad_address'));
        }
        $port = $parts['port'] ?? 443;
        $address = self::publicAddress($parts['host']);
        $answer = '';
        $tooBig = false;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS_STR => 'https',
            // A redirect could lead to an internal address, or give the key to someone else.
            CURLOPT_FOLLOWLOCATION => false,
            // Connects to the address that was checked, even if the name changes meanwhile.
            CURLOPT_RESOLVE => ["{$parts['host']}:{$port}:{$address}"],
            CURLOPT_PROXY => '',
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'ChannelSync/1.0',
            CURLOPT_WRITEFUNCTION => static function ($curl, string $piece) use (&$answer, &$tooBig): int {
                $tooBig = strlen($answer) + strlen($piece) > Feed::MAX_BYTES;
                if ($tooBig) {
                    return 0;
                }
                $answer .= $piece;

                return strlen($piece);
            },
        ]);
        if (PHP_OS_FAMILY === 'Windows' && !ini_get('curl.cainfo')) {
            // PHP for Windows brings no list of certificates: uses the one of the system.
            curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }
        $done = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($tooBig) {
            throw new ChannelException(lang('Channels.too_big', [Feed::MAX_BYTES / 1048576]));
        }
        if ($done === false) {
            log_message('error', '[channels] ' . curl_error($curl));
            throw new ChannelException(lang('Channels.no_answer'));
        }
        if ($status < 200 || $status > 299) {
            throw new ChannelException(lang('Channels.bad_answer', [$status]));
        }

        return $answer;
    }

    /** The checked address of a server outside the internal network. */
    public static function publicAddress(string $host): string
    {
        $addresses = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [$host] : (gethostbynamel($host . '.') ?: []);
        foreach ($addresses as $address) {
            if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                throw new ChannelException(lang('Channels.bad_address'));
            }
        }

        return $addresses[0] ?? throw new ChannelException(lang('Channels.no_answer'));
    }
}
