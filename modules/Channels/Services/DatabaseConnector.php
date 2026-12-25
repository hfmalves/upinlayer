<?php

namespace Modules\Channels\Services;

use Modules\Channels\Config\Channels;
use PDO;
use PDOException;

/** Opens the SQL Server of a channel. The user of the database should only be able to read. */
class DatabaseConnector
{
    /** Server, with an optional \INSTANCE and ,port. */
    public const HOST = '/\A([A-Za-z0-9](?:[A-Za-z0-9._-]{0,120}))(?:\\\\[A-Za-z0-9_$]{1,30})?(?:,\d{1,5})?\z/';

    public function open(array $channel): PDO
    {
        $internal = $this->check((string) $channel['db_host']);
        $drivers = PDO::getAvailableDrivers();
        try {
            $password = service('encrypter')->decrypt((string) base64_decode((string) $channel['db_password'], true));
        } catch (\Throwable) {
            throw new ChannelException(lang('Channels.password_needed'));
        }
        // Servers inside the network rarely have a certificate that can be checked; outside it is required.
        $trust = $internal ? 'yes' : 'no';
        // The rules of the form already refuse ; { } and quotes in these values.
        if (in_array('sqlsrv', $drivers, true)) {
            $address = "sqlsrv:Server={$channel['db_host']};Database={$channel['db_name']};LoginTimeout=10;Encrypt=yes;"
                . "TrustServerCertificate={$trust};ApplicationIntent=ReadOnly";
        } elseif (in_array('odbc', $drivers, true)) {
            $driver = config(Channels::class)->odbcDriver;
            $address = "odbc:Driver={{$driver}};Server={$channel['db_host']};Database={$channel['db_name']};Encrypt=yes";
            // The old driver of Windows does not know this option.
            $address .= $driver === 'SQL Server' ? '' : ";TrustServerCertificate={$trust}";
        } else {
            throw new ChannelException(lang('Channels.no_driver'));
        }
        try {
            return new PDO($address, (string) $channel['db_user'], $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $error) {
            log_message('error', '[channels] SQL Server: ' . $error->getMessage());
            throw new ChannelException(lang(str_contains($error->getMessage(), '28000') ? 'Channels.db_login' : 'Channels.db_unreachable'));
        }
    }

    /** @return bool Whether it is one of the internal servers that the platform allows. */
    protected function check(string $host): bool
    {
        if (!preg_match(self::HOST, $host, $parts)) {
            throw new ChannelException(lang('Channels.db_unreachable'));
        }
        $allowed = array_map(static fn (string $name): string => strtolower(trim($name)), explode(',', config(Channels::class)->databaseHosts));
        if (in_array(strtolower($parts[1]), $allowed, true)) {
            return true;
        }
        try {
            Http::publicAddress($parts[1]);
        } catch (ChannelException) {
            throw new ChannelException(lang('Channels.db_not_allowed'));
        }

        return false;
    }
}
