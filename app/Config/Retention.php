<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** How long technical records are kept. "php spark data:clean" applies it. A value of 0 keeps them forever. */
class Retention extends BaseConfig
{
    /** IP addresses in the action log and in the last sign-in of each account. */
    public int $ipDays = 180;

    /** Whole records of the action log. */
    public int $auditDays = 730;

    /** Sessions, invitations and password links, counted from the day they expire. */
    public int $tokenDays = 30;

    /** Notices of the bell, read or not. */
    public int $notificationDays = 180;

    /** Application log files. */
    public int $logFileDays = 90;
}
