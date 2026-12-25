<?php

/** Run: php tests/integration/auth_views.php. No database or email is used. */
declare(strict_types=1);

ob_start();
define('ENVIRONMENT', 'testing');
define('FCPATH', dirname(__DIR__, 2) . '/public/');
require dirname(__DIR__, 2) . '/app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, (string) $error . PHP_EOL);
    exit(1);
});

function verifyAuthView(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$request = new CodeIgniter\HTTP\IncomingRequest(
    config(Config\App::class),
    new CodeIgniter\HTTP\SiteURI(config(Config\App::class)),
    null,
    new CodeIgniter\HTTP\UserAgent(),
);
Config\Services::injectMock('request', $request);
session()->set('2fa', ['email' => 'user@example.test']);
verifyAuthView(is_file(APPPATH . 'Language/pt/auth.php'), 'Portuguese auth translation file is missing.');
$numberOfViews = 0;
foreach (config(Config\App::class)->supportedLocales as $locale) {
    $request->setLocale($locale);
    service('language')->setLocale($locale);
    foreach (
        [
            'screen_options',
            'change_theme',
            'panel_title',
            'panel_description',
            'show_password',
            'hide_password',
            'request_error',
        ] as $key
    ) {
        verifyAuthView(lang('auth.' . $key) !== 'auth.' . $key, 'Missing auth translation: ' . $locale . '/' . $key);
    }
    foreach (['login', 'forgot-password', 'reset-password', '2-step-code'] as $page) {
        $html = view('auth/' . $page, ['token' => 'test-token']);
        verifyAuthView(
            str_contains($html, 'ah-auth ah-auth-cover') && str_contains($html, 'ah-auth-art'),
            'Original panel layout missing: ' . $locale . '/' . $page,
        );
        verifyAuthView(
            !str_contains($html, 'auth-full-bg') && !str_contains($html, 'Skote'),
            'Old auth layout remains.',
        );
        verifyAuthView(
            !str_contains($html, 'ah-auth-providers') &&
                !str_contains($html, 'data-auth-provider') &&
                !str_contains($html, 'Or continue with'),
            'Social sign-in demo remains.',
        );
        verifyAuthView(
            !str_contains($html, 'data-auth-form') && !str_contains($html, 'dist/js/front.js'),
            'Template demo would handle real credentials.',
        );
        verifyAuthView(
            !preg_match(
                '~(?:auth\.(?:panel_title|panel_description|screen_options|change_theme|languages\.)|Common\.language)~',
                $html,
            ),
            'Translation key displayed on auth page.',
        );
        $previousErrors = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);
        $xpath = new DOMXPath($document);
        verifyAuthView($xpath->query('//form')->length === 1, 'Auth page contains duplicated forms.');
        verifyAuthView(
            $xpath->query('//form')->item(0)->getAttribute('action') === site_url('auth/' . $page),
            'Auth endpoint changed.',
        );
        if ($page === 'login') {
            foreach (['email', 'password'] as $field) {
                verifyAuthView($xpath->query('//input[@name="' . $field . '"]')->length === 1, 'Login field missing.');
            }
        }
        if ($page === 'reset-password') {
            foreach (['token', 'password', 'password_confirm'] as $field) {
                verifyAuthView($xpath->query('//input[@name="' . $field . '"]')->length === 1, 'Reset field changed.');
            }
        }
        if ($page === '2-step-code') {
            for ($digit = 1; $digit <= 6; $digit++) {
                verifyAuthView($xpath->query('//input[@name="d' . $digit . '"]')->length === 1, '2FA payload changed.');
            }
        }
        foreach ($xpath->query('//link[@rel="stylesheet"] | //script[@src] | //img[@src]') as $asset) {
            $url = $asset->getAttribute($asset->tagName === 'link' ? 'href' : 'src');
            if (parse_url($url, PHP_URL_HOST) !== parse_url(base_url(), PHP_URL_HOST)) {
                continue;
            }
            $path = FCPATH . ltrim((string) parse_url($url, PHP_URL_PATH), '/');
            // The purchased theme files are not in Git, so a fresh copy such as GitHub does not have them.
            if (str_starts_with($path, FCPATH . 'vendor/') && !is_dir(FCPATH . 'vendor')) {
                continue;
            }
            verifyAuthView(is_file($path) && filesize($path) > 0, 'Missing auth asset: ' . $path);
            if (str_ends_with($path, '.css')) {
                verifyAuthView(
                    str_contains($path, '/vendor/') || str_contains($path, '/dist/css/front.css'),
                    'Old theme stylesheet remains.',
                );
            }
        }
        $numberOfViews++;
    }
}

echo 'PASS: ' .
    $numberOfViews .
    ' translated auth pages, cover structure, local CSS/JS and unchanged form endpoints/fields.' .
    PHP_EOL;
ob_end_flush();
