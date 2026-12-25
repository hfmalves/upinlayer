<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Who provides the service, as shown in the legal texts. Set it in .env, for example: legal.name = 'Company, Lda.' */
class Legal extends BaseConfig
{
    public string $name = '';
    public string $taxNumber = '';
    public string $address = '';
    public string $email = '';
}
