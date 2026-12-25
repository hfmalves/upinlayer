<?php

/** Run: php tests/integration/domains.php. Addresses of the companies, sign-in through them and links in emails. */
require __DIR__ . '/_boot.php';

use App\Controllers\Auth\AuthController;
use App\Controllers\Platform\DomainsController;
use App\Filters\Domains\DomainFilter;
use App\Services\Domains\CompanyDomains;
use App\Services\Domains\DnsCheck;
use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\SiteURI;

/** Error key of a refused change, or null when it was accepted. */
function refusal(callable $task): ?string
{
    try {
        $task();
    } catch (InvalidArgumentException $error) {
        return $error->getMessage();
    }

    return null;
}

/** Puts the filter in front of a request to this address. */
function visit(string $host, string $path = 'auth/login'): mixed
{
    service('superglobals')->setServer('HTTP_HOST', $host);
    $request = request();
    $property = new ReflectionProperty($request, 'uri');
    $property->setValue($request, new SiteURI(config(Config\App::class), $path));

    return (new DomainFilter())->before($request);
}

config(Config\App::class)->baseURL = 'https://app.example.test/';
$settings = config(Config\Domains::class);
$settings->base = '';
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug');
$create = static fn (string $name, string $plan): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => (int) $plans[$plan]],
    ['name' => $name, 'email' => strtolower($name) . '@example.test'],
);

$records = [];
$dns = new DnsCheck(static function (string $name, int $type) use (&$records): array {
    return $records[$name][$type] ?? [];
});
$domains = new CompanyDomains($dns);
Config\Services::injectMock('domains', $domains);

// Subdomains off.
$old = $create('Old', 'starter')['client_id'];
check($domains->all($old) === [], 'A subdomain was created while they are off.');
check($domains->url('x', $old) === 'https://app.example.test/x', 'Link without a domain is wrong.');

// Subdomains on.
$settings->base = 'example.test';
$first = $create('First', 'starter')['client_id'];
$second = $create('Second', 'pro')['client_id'];
check($domains->all($first)[0]['domain'] === 'first.example.test', 'New company has no subdomain.');
check((bool) $domains->all($first)[0]['is_primary'], 'The first subdomain is not the main one.');
check($domains->suggest('app') === 'app-2.example.test', 'A reserved name was suggested.');
check($domains->suggest('first') === 'first-2.example.test', 'A name in use was suggested.');

foreach (
    [
        'first' => 'used',
        'admin' => 'reserved',
        'app.example.test' => 'reserved',
        'a.b.example.test' => 'invalid',
        'not valid' => 'invalid',
        '-bad' => 'invalid',
        '10.0.0.1' => 'invalid',
        '' => 'invalid',
        'example.test/path' => 'invalid',
    ] as $value => $expected
) {
    $result = refusal(static fn () => $domains->add($second, (string) $value, true));
    check($result === $expected, 'Wrong answer to "' . $value . '": ' . var_export($result, true));
}
check(
    refusal(static fn () => $domains->add($first, 'portal.first.pt', false)) === 'not_in_plan',
    'Custom domain accepted outside the plan.',
);

// Custom domain: useless until it points to this server.
$customId = $domains->add($second, 'https://Portal.Second.pt/', true);
check($domains->find('portal.second.pt') === null, 'A domain that was not verified is in use.');
check(refusal(static fn () => $domains->makePrimary($second, $customId)) === 'not_ready', 'It became the main one.');
check(!$domains->verify($second, $customId), 'Verified without DNS records.');
$records['portal.second.pt'][DNS_CNAME] = [['target' => 'elsewhere.test']];
check(!$domains->verify($second, $customId), 'Verified while pointing to another server.');
$records['portal.second.pt'][DNS_CNAME] = [['target' => 'App.Example.test.']];
check($domains->verify($second, $customId), 'CNAME to this server was refused.');
$records = [
    'a.test' => [DNS_A => [['ip' => '10.1.1.1']]],
    'app.example.test' => [DNS_A => [['ip' => '10.1.1.1']]],
];
check($dns->pointsTo('a.test', ['app.example.test']), 'Same address was refused.');
check($dns->pointsTo('a.test', ['10.1.1.1']) && !$dns->pointsTo('a.test', ['10.1.1.2']), 'IP target is wrong.');
check(!$dns->pointsTo('none.test', ['unknown.test']), 'Two names without records are the same.');

// One company cannot touch the domains of another.
foreach (['verify', 'makePrimary', 'remove'] as $method) {
    check(
        refusal(static fn () => $domains->{$method}($first, $customId)) === 'not_found',
        'Domain of another company was reached: ' . $method,
    );
}

$domains->makePrimary($second, $customId);
$rows = $domains->all($second);
check(array_sum(array_column($rows, 'is_primary')) === 1, 'There must be a single main domain.');
check((bool) $domains->all($first)[0]['is_primary'], 'Another company lost its main domain.');
check($domains->url('/a?b=c', $second) === 'https://portal.second.pt/a?b=c', 'Link does not use the main domain.');
check($domains->url('a', null) === 'https://app.example.test/a', 'Platform link is wrong.');

// A plan without custom domains stops them, and the links go back to the subdomain.
$db->table('clients')->where('id', $second)->update(['plan_id' => $plans['starter']]);
$fresh = new CompanyDomains($dns);
check($fresh->find('portal.second.pt') === null, 'Custom domain still works outside the plan.');
check($fresh->url('a', $second) === 'https://second.example.test/a', 'Link uses a domain that is off.');
$db->table('clients')->where('id', $second)->update(['plan_id' => $plans['pro']]);

// Requests.
check(visit('app.example.test') === null && visit('localhost:8080') === null, 'Platform address was refused.');
check($domains->currentId() === null, 'The platform address belongs to a company.');
check(visit('FIRST.example.test:443') === null && $domains->currentId() === $first, 'Company was not recognised.');
throws(PageNotFoundException::class, static fn () => visit('nobody.example.test'), 'Unknown subdomain was opened.');
$answer = visit('attacker.test');
check(
    $answer instanceof ResponseInterface && $answer->getHeaderLine('Location') === 'https://app.example.test/',
    'Unknown domain was not sent to the platform.',
);
foreach (['admin', 'admin/login', 'admin/companies/1'] as $path) {
    throws(
        PageNotFoundException::class,
        static fn () => visit('first.example.test', $path),
        'Platform area opened in the address of a company: ' . $path,
    );
}
session()->set('auth', ['user' => ['id' => 1, 'client_id' => $second], 'logged_in' => true]);
visit('second.example.test');
check((bool) session('auth.logged_in'), 'Session of the right company was closed.');
visit('first.example.test');
check(!session('auth.logged_in'), 'Session of another company stays open.');

// The pages stay in the address of the request, only when it is a full name.
$factory = Config\Services::siteurifactory(config(Config\App::class), service('superglobals'), false);
service('superglobals')->setServer('REQUEST_URI', '/auth/login');
service('superglobals')->setServer('SCRIPT_NAME', '/index.php');
check($factory->createFromGlobals()->getHost() === 'first.example.test', 'The page left the company address.');

// Sign-in: accounts of other companies do not exist here.
$sessionConfig = config(Config\Session::class);
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler($sessionConfig, '127.0.0.1'),
    $sessionConfig,
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);
$db->table('users')->where('client_id >', 0)->update(['password' => password_hash('Right-password-1', PASSWORD_DEFAULT)]);
$signIn = static function (string $host, string $email): int {
    service('superglobals')->setServer('HTTP_HOST', $host);
    session()->remove(['auth', 'permissions']);
    Config\Services::resetSingle('response');

    return call(AuthController::class, 'authenticate', ['email' => $email, 'password' => 'Right-password-1'])
        ->getStatusCode();
};
check($signIn('first.example.test', 'second@example.test') === 401, 'Signed in at another company.');
$attempts = (int) $db->table('users')->where('client_id', $second)->get()->getRowArray()['login_attempts'];
check($attempts === 0, 'Another company can block this account.');
check($signIn('first.example.test', 'first@example.test') === 200, 'Could not sign in at the own company.');
check($signIn('app.example.test', 'second@example.test') === 200, 'Could not sign in at the platform address.');

// Recovery: nothing is created from the address of another company.
$tokens = static fn (): int => $db->table('users_tokens')->where('name', 'reset')->countAllResults();
service('superglobals')->setServer('HTTP_HOST', 'first.example.test');
call(AuthController::class, 'sendResetLink', ['email' => 'second@example.test']);
check($tokens() === 0, 'Recovery started from another company.');
call(AuthController::class, 'sendResetLink', ['email' => 'first@example.test']);
check($tokens() === 1, 'Recovery did not start.');

// Name and logo of the sign-in.
$db->table('settings_company')
    ->where('client_id', $first)
    ->update(['trade_name' => 'First & Sons', 'logo' => 'uploads/logo.png']);
$html = view('auth/login');
check(str_contains($html, 'First &amp; Sons') && str_contains($html, 'uploads/logo.png'), 'Company brand is missing.');
service('superglobals')->setServer('HTTP_HOST', 'app.example.test');
check(!str_contains(view('auth/login'), 'First &amp; Sons'), 'Company brand shown at the platform address.');

// Question of the web server before it asks for a certificate.
foreach (['first.example.test' => 200, 'app.example.test' => 200, 'attacker.test' => 404, '' => 404] as $host => $code) {
    Config\Services::resetSingle('response');
    check(
        call(DomainsController::class, 'allowed', ['domain' => $host])->getStatusCode() === $code,
        'Wrong certificate answer: ' . $host,
    );
}

// Platform page and translations.
foreach (config(Config\App::class)->supportedLocales as $locale) {
    service('language')->setLocale($locale);
    $html = view('platform/partials/domains', ['domains' => $domains->all($second), 'url' => '/x']);
    check(str_contains($html, 'portal.second.pt') && !str_contains($html, 'Domains.'), 'Missing text: ' . $locale);
}
$domains->remove($second, $customId);
check($domains->find('portal.second.pt') === null, 'A removed domain still works.');

fwrite(STDOUT, "PASS: company domains, verification, sign-in and links.\n");
