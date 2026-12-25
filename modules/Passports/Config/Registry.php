<?php

namespace Modules\Passports\Config;

use CodeIgniter\Config\BaseConfig;
use Modules\Passports\Services\Registry\SimulatedRegistry;

/** Registry that receives the passports. The simulator is replaced here when there is access to the European one. */
class Registry extends BaseConfig
{
    /** @var class-string<\Modules\Passports\Services\Registry\RegistryAdapter> */
    public string $adapter = SimulatedRegistry::class;

    /** After these attempts someone has to look at it. */
    public int $maxAttempts = 8;
}
