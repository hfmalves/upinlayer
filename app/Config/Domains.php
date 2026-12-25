<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Addresses of the companies. The platform itself always uses the host of app.baseURL. */
class Domains extends BaseConfig
{
    /**
     * Domain that receives one subdomain per company, for example: domains.base = 'example.com'
     * Set it only after the server and the DNS answer for every subdomain (*.example.com), because the
     * links in emails start using them. While empty, only custom domains are available.
     */
    public string $base = '';

    /** Names or IP addresses that a custom domain must point to. While empty, the host of app.baseURL. */
    public array $targets = [];

    /** Subdomains that no company can have. */
    public array $reserved = [
        'www',
        'admin',
        'api',
        'app',
        'mail',
        'email',
        'smtp',
        'imap',
        'pop',
        'ftp',
        'ns1',
        'ns2',
        'autodiscover',
        'autoconfig',
        'status',
        'support',
        'test',
        'staging',
        'dev',
    ];
}
