<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * The only place that names and colours the product. Each value can be replaced in .env,
 * for example: brand.name = 'TraceLayer'
 */
class Brand extends BaseConfig
{
    /** Shown in the menus, page titles, sign-in and as the default email sender. */
    public string $name = 'CondoLayer';

    /** Files inside public/. */
    public string $logo = 'assets/brand.svg';
    public string $favicon = 'assets/brand.svg';

    /** Company shown in the footer. Leave the name empty to hide it. */
    public string $vendorName = 'SilentLogic';
    public string $vendorUrl = 'https://silentlogic.pt';

    /**
     * Theme colours: blue, green, orange, teal, purple, red, yellow, pink, gray or black.
     * $palette paints the side menu and also accepts white; $primary paints the buttons and links, and
     * auto follows the palette; $accent is used by the white menu; $finish is gradient or flat.
     */
    public string $palette = 'blue';
    public string $primary = 'auto';
    public string $accent = 'blue';
    public string $finish = 'gradient';
}
