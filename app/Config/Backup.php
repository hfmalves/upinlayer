<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Backups made every day by the worker. The .env file is never inside them: keep it somewhere else. */
class Backup extends BaseConfig
{
    /** Folder of the backups. Never one that the web server shows. */
    public string $folder = WRITEPATH . 'backups';

    /** Second folder, on another disk or server. A backup that is only on this server is lost with it. */
    public string $copyTo = '';

    /** Password of the ZIP files (AES-256). Without it they can be read by whoever gets them. */
    public string $password = '';

    /** How many days are kept. */
    public int $keepDays = 14;

    /** After that, the first backup of each month stays for this many months. */
    public int $keepMonths = 6;

    /** The page of the platform warns when the last backup is older than this many hours. */
    public int $warnAfter = 36;
}
