<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** What happens around the end of a plan. A company without an end date is never limited. */
class Plans extends BaseConfig
{
    /** Days before the end on which the owners receive an email. The highest one also starts the notice on screen. */
    public array $warningDays = [15, 3, 1];

    /** Days after the end with full access. After that the company can only read its data. */
    public int $graceDays = 7;

    /** Requests that keep working while the company can only read. */
    public array $allowedInReadOnly = ['notifications', 'account', 'account/*', 'legal/*', 'settings/company/plan/*'];
}
