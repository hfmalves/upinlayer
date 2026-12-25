<?php

/** Run: php tests/integration/brand.php. The product identity comes only from Config\Brand. */
require __DIR__ . '/_boot.php';

request();
$original = brand()->name;
brand()->name = 'Outro <Produto>';
brand()->logo = 'assets/outro.svg';
brand()->favicon = 'assets/outro.ico';
brand()->palette = 'green';
brand()->vendorName = '';
session()->set('platform_admin', ['id' => 1, 'name' => 'Boss', 'email' => 'boss@example.test']);
$pages = [
    'platform' => view('platform/companies/index', [
        'title' => 'x',
        'companies' => [],
        'filters' => ['q' => '', 'plan' => 0, 'status' => ''],
        'plans' => [],
        'pager' => service('pager')->store('default', 1, 20, 0),
    ]),
    'login' => view('platform/login', ['title' => 'x']),
    'app' => view('settings/index', ['title' => 'x', 'areas' => []]),
];
foreach ($pages as $page => $html) {
    check(
        str_contains($html, 'Outro &lt;Produto&gt;') &&
            !str_contains($html, $original) &&
            !str_contains($html, 'Outro <'),
        'Product name is not taken from the brand: ' . $page,
    );
    check(
        str_contains($html, 'assets/outro.svg') &&
            str_contains($html, 'assets/outro.ico') &&
            !str_contains($html, 'assets/brand.svg'),
        'Logo is not taken from the brand: ' . $page,
    );
    check(
        str_contains($html, 'data-palette="green" data-primary="green"') && str_contains($html, '"palette":"green"'),
        'Colours are not taken from the brand: ' . $page,
    );
    check(!str_contains($html, 'silentlogic'), 'Empty vendor is still shown: ' . $page);
}
foreach (
    new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH, FilesystemIterator::SKIP_DOTS)) as $file
) {
    if ($file->getFilename() === 'Brand.php') {
        continue;
    }
    check(
        !preg_match('~condolayer|tracelayer|silentlogic~i', file_get_contents($file->getPathname())),
        'Product name is fixed in ' . $file->getPathname(),
    );
}

echo 'PASS: name, logo, colours and footer come only from the brand file.' . PHP_EOL;
ob_end_flush();
