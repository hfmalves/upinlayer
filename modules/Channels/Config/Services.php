<?php

namespace Modules\Channels\Config;

use CodeIgniter\Config\BaseService;
use Modules\Channels\Services\DatabaseConnector;
use Modules\Channels\Services\Http;

class Services extends BaseService
{
    public static function channelHttp(bool $getShared = true): Http
    {
        return $getShared ? static::getSharedInstance('channelHttp') : new Http();
    }

    public static function channelDatabase(bool $getShared = true): DatabaseConnector
    {
        return $getShared ? static::getSharedInstance('channelDatabase') : new DatabaseConnector();
    }
}
