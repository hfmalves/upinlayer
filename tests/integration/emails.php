<?php

/** Run: php tests/integration/emails.php. Uses only a separate in-memory SQLite database. */
declare(strict_types=1);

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

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = Config\Database::connect(
    ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'et_', 'DBDebug' => true],
    false,
);
$db->query(
    'CREATE TABLE et_email_templates (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, uuid TEXT, name TEXT, slug TEXT, locale TEXT, subject TEXT, body_html TEXT, variables TEXT, is_system INTEGER DEFAULT 1, is_active INTEGER DEFAULT 1, created_at TEXT, updated_at TEXT, deleted_at TEXT, UNIQUE(client_id, slug, locale))',
);
$db->query(
    'CREATE TABLE et_settings_email_templates (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, name TEXT, code TEXT, category TEXT, locale TEXT DEFAULT "pt", subject TEXT, body_html TEXT, variables TEXT, is_active INTEGER DEFAULT 1, created_at TEXT, updated_at TEXT, UNIQUE(client_id, code, locale))',
);
$db->query(
    'CREATE TABLE et_settings_emails (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER UNIQUE, sender_name TEXT, sender_email TEXT, reply_to_email TEXT, email_signature TEXT, created_at TEXT, updated_at TEXT)',
);
$db->query(
    'CREATE TABLE et_settings_email_signatures (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, locale TEXT, signature_html TEXT, created_at TEXT, updated_at TEXT, UNIQUE(client_id, locale))',
);
foreach (['pt', 'en'] as $locale) {
    $db->table('email_templates')->insert([
        'client_id' => null,
        'name' => 'Login',
        'slug' => 'auth.login',
        'locale' => $locale,
        'subject' => 'Global ' . $locale,
        'body_html' => '<p>{{user_name}}</p>',
        'variables' => '["user_name"]',
    ]);
}
$db->table('email_templates')->insert([
    'client_id' => 1,
    'name' => 'My login',
    'slug' => 'auth.login',
    'locale' => 'pt',
    'subject' => 'Private subject',
    'body_html' => '<p>Custom {{user_name}}</p>',
    'variables' => '["user_name"]',
]);
$db->table('email_templates')->insert([
    'client_id' => 2,
    'name' => 'Hidden',
    'slug' => 'private.hidden',
    'locale' => 'fr',
    'subject' => 'Hidden',
    'body_html' => '<p>Secret</p>',
]);
$db->table('settings_email_templates')->insert([
    'client_id' => 1,
    'name' => 'Welcome',
    'code' => 'user.welcome',
    'subject' => 'Welcome',
    'body_html' => '<p>Hello</p>',
]);
$model = new App\Models\Settings\Emails\EmailTemplateAdminModel($db);
$listing = $model->listingForClient(1, 'pt');
check(count($listing) === 2, 'Listing omitted a source or exposed another tenant.');
$variants = $model->variantsForClient(1, 'email', 'auth.login');
check(
    $variants['pt']['subject'] === 'Private subject' && $variants['en']['subject'] === 'Global en',
    'Tenant override or global fallback is incorrect.',
);
check($variants['en']['variables'] === ['user_name'], 'Allowed variables lost.');
check($model->variantsForClient(1, 'email', 'private.hidden') === [], 'Another tenant template was exposed.');
$model->saveTemplateForClient(1, 'email', 'auth.login', [
    'en' => ['subject' => 'My English', 'body_html' => '<p>Hello {{user_name}}</p>', 'is_active' => false],
]);
check(
    $model->variantsForClient(1, 'email', 'auth.login')['en']['subject'] === 'My English',
    'Tenant override was not created.',
);
check(
    $db->table('email_templates')->where('client_id', null)->where('locale', 'en')->get()->getRowArray()['subject'] ===
        'Global en',
    'Editing changed the global template.',
);
try {
    $model->saveTemplateForClient(1, 'email', 'auth.login', [
        'xx' => ['subject' => 'Denied', 'body_html' => '<p>Denied</p>', 'is_active' => true],
    ]);
    throw new RuntimeException('Unsupported language was accepted.');
} catch (InvalidArgumentException) {
}
try {
    $model->saveTemplateForClient(1, 'email', 'private.hidden', [
        'pt' => ['subject' => 'Denied', 'body_html' => '<p>Denied</p>', 'is_active' => true],
    ]);
    throw new RuntimeException('Another tenant template was translated.');
} catch (InvalidArgumentException) {
}
$french = ['fr' => ['subject' => 'Bonjour', 'body_html' => '<p>Bonjour</p>', 'is_active' => true]];
$model->saveTemplateForClient(1, 'email', 'auth.login', $french);
$added = $model->variantsForClient(1, 'email', 'auth.login')['fr'];
check(
    $added['subject'] === 'Bonjour' && $added['name'] === 'My login' && $added['variables'] === ['user_name'],
    'New translation was not added.',
);
check(!isset($model->variantsForClient(2, 'email', 'auth.login')['fr']), 'New translation leaked across tenants.');
foreach ([1, 2] as $_) {
    $model->saveTemplateForClient(1, 'settings', 'user.welcome', $french);
}
$legacy = $model->variantsForClient(1, 'settings', 'user.welcome');
check(
    array_keys($legacy) === ['pt', 'fr'] &&
        $legacy['pt']['subject'] === 'Welcome' &&
        $legacy['fr']['subject'] === 'Bonjour',
    'Legacy translation was not kept apart.',
);
check(count($model->listingForClient(1, 'fr')) === 2, 'Translations were listed as separate templates.');
$model->saveTemplateForClient(1, 'settings', 'user.welcome', [
    'pt' => ['subject' => 'Updated welcome', 'body_html' => '<p>Updated</p>', 'is_active' => true],
]);
check(
    $model->variantsForClient(1, 'settings', 'user.welcome')['pt']['subject'] === 'Updated welcome',
    'Legacy template was not saved.',
);
$locales = config(Config\App::class)->supportedLocales;
$signatures = array_fill_keys($locales, '<p>Signature</p>');
$signatures['en'] = '<p>English signature</p>';
$model->saveSenderForClient(1, [
    'sender_name' => 'My company',
    'sender_email' => 'sender@example.test',
    'reply_to_email' => '',
    'signatures' => $signatures,
]);
$model->saveSenderForClient(1, [
    'sender_name' => 'My company',
    'sender_email' => 'sender@example.test',
    'reply_to_email' => '',
    'signatures' => $signatures,
]);
check(
    $db->table('settings_email_signatures')->where('client_id', 1)->countAllResults() === count($locales),
    'Signature save duplicated translations.',
);
check(
    $model->senderForClient(1, $locales)['signatures']['en'] === '<p>English signature</p>',
    'Signature language was ignored.',
);
check($model->senderForClient(2, $locales)['signatures']['en'] === '', 'Signature leaked across tenants.');
foreach ($locales as $locale) {
    $labels = lang('Admin/EmailEditor.ui', [], $locale);
    check(
        is_array($labels) && isset($labels['sender_tab'], $labels['saved'], $labels['save_all']),
        'Missing editor translations: ' . $locale,
    );
}
try {
    $model->listingForClient(0, 'pt');
    throw new RuntimeException('Invalid tenant accepted.');
} catch (InvalidArgumentException) {
}
echo 'PASS: both template sources, language fallback, tenant isolation, safe global overrides and translated signatures.' .
    PHP_EOL;
