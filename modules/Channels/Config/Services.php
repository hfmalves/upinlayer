<?php

namespace Modules\Channels\Config;

use CodeIgniter\Config\BaseService;
use Modules\Channels\Services\Http;

class Services extends BaseService
{
    public static function channelHttp(bool $getShared = true): Http
    {
        return $getShared ? static::getSharedInstance('channelHttp') : new Http();
    }
}
