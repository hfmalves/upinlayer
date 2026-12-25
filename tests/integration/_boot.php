<?php

/** Shared start of the integration tests: a fresh in-memory SQLite database with the base migrations. */
declare(strict_types=1);

ob_start();
define('ENVIRONMENT', 'testing');
define('FCPATH', dirname(__DIR__, 2) . '/public/');
require dirname(__DIR__, 2) . '/app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
// No test reaches a mail server, even when it forgets to replace the sender.
Config\Services::injectMock('email', new CodeIgniter\Test\Mock\MockEmail(config(Config\Email::class)));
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

function throws(string $class, callable $callback, string $message): void
{
    try {
        $callback();
    } catch (Throwable $error) {
        if ($error instanceof $class) {
            return;
        }
        throw $error;
    }
    throw new RuntimeException($message);
}

/** Replaces the console request by a web one with the given data. */
function request(array $post = []): CodeIgniter\HTTP\IncomingRequest
{
    $request = new CodeIgniter\HTTP\IncomingRequest(
        config(Config\App::class),
        new CodeIgniter\HTTP\SiteURI(config(Config\App::class)),
        null,
        new CodeIgniter\HTTP\UserAgent(),
    );
    $request->setGlobal('post', $post);
    $request->setGlobal('get', $post);
    Config\Services::injectMock('request', $request);

    return $request;
}

/** Runs a controller action with the given data. */
function call(string $controller, string $method, array $post = [], array $arguments = []): mixed
{
    $request = request($post);
    $instance = new $controller();
    $instance->initController($request, service('response'), service('logger'));

    return $instance->{$method}(...$arguments);
}

$databaseConfig = config(Config\Database::class);
check(
    $databaseConfig->defaultGroup === 'tests' &&
        $databaseConfig->tests['DBDriver'] === 'SQLite3' &&
        $databaseConfig->tests['database'] === ':memory:',
    'Only an in-memory test database is allowed.',
);
$db = db_connect();
$migrations = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
$migrations->setNamespace('App');
check($migrations->latest(), 'Fresh base migration failed.');
