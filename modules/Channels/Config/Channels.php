<?php

namespace Modules\Channels\Config;

use CodeIgniter\Config\BaseConfig;

class Channels extends BaseConfig
{
    /**
     * SQL Servers inside the network that the companies may use, separated by commas. Any other must have a public
     * address, so that nobody explores the internal network through a channel.
     * In .env: channels.databaseHosts = '192.168.1.10, ERPSERVER'
     */
    public string $databaseHosts = '';

    /** Used when PHP has pdo_odbc and not pdo_sqlsrv. */
    public string $odbcDriver = 'ODBC Driver 18 for SQL Server';
}
