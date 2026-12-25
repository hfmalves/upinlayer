<?php

/** Run: php tests/integration/plan_requests.php. A company asks for a plan and it only changes when the platform approves. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\CompaniesController;
use App\Controllers\Platform\PlanRequestsController;
use App\Controllers\Settings\Company\CompanyController;
use App\Models\Platform\PlatformAdminsModel;
use App\Services\Plans\PlanRequests;
use App\Services\Platform\TenantProvisioner;

foreach (['Catalog', 'Channels', 'Traceability', 'Evidence', 'Requests', 'Passports', 'Api'] as $module) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace('Modules\\' . $module);
    check($runner->latest(), 'Migration failed: ' . $module);
}
$mailer = new class () {
    public array $sent = [];

    public function send(string $to, string $slug, array $data = [], ?int $clientId = null, ?string $locale = null): bool
    {
        $this->sent[] = compact('to', 'slug', 'data');

        return true;
    }

    public function take(): array
    {
        $sent = array_map(static fn (array $mail): string => $mail['to'] . ' ' . $mail['slug'], $this->sent);
        $this->sent = [];

        return $sent;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_map(intval(...), array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug'));
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => $plans['pro']],
    ['name' => $name . ' Owner', 'email' => strtolower($name) . '@example.test'],
);
$alfa = $create('Alfa');
$beta = $create('Beta');
model(PlatformAdminsModel::class)->savePassword('root@example.test', 'Root', 'Long password 123');
model(PlatformAdminsModel::class)->savePassword('off@example.test', 'Off', 'Long password 123');
$db->table('platform_admins')->where('email', 'off@example.test')->update(['status' => 0]);
$signIn = static function (array $account): void {
    session()->set('auth', ['logged_in' => true, 'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'Ana <b>', 'email' => 'x']]);
    service('roles')->refreshSession($account['user_id']);
};
session()->set('platform_admin', ['id' => 1, 'name' => 'Root', 'email' => 'root@example.test']);
$run = static function (string $class, string $method, array $post = [], array $arguments = [], ?array $json = null): array {
    service('validation')->reset();
    $request = request($post);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    if ($json !== null) {
        $request->setHeader('Content-Type', 'application/json')->setBody(json_encode($json));
    }
    $controller = new $class();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}(...$arguments)->getJSON(), true);
};
$ask = static fn (string $plan): array => $run(CompanyController::class, 'upgradePlan', [], [], ['plan_id' => $plans[$plan]]);
$planOf = static fn (array $account): int => (int) $db->table('clients')->where('id', $account['client_id'])->get()->getRowArray()['plan_id'];
$last = static fn (): array => $db->table('plan_requests')->orderBy('id', 'DESC')->get()->getRowArray();
$decide = static fn (string $method, int $id, string $answer = ''): array => $run(PlanRequestsController::class, $method, ['answer' => $answer], [$id]);

// Asking changes nothing but tells the active administrators.
$signIn($alfa);
check(!$ask('pro')['success'], 'The current plan was accepted.');
check($ask('enterprise')['success'] && $planOf($alfa) === $plans['pro'], 'The plan changed without approval.');
check(str_contains($mailer->sent[0]['data']['requested_by'], '&lt;b&gt;'), 'Name not escaped in the email.');
check($mailer->take() === ['root@example.test platform.plan_requested'], 'Wrong administrators told.');
check($ask('business')['message'] === lang('Billing.request_exists'), 'Two requests waiting.');
$page = call(CompanyController::class, 'plan');
check(str_contains($page, 'settings/company/plan/cancel') && str_contains($page, 'Enterprise'), 'The company does not see its request.');
throws(CodeIgniter\Database\Exceptions\DatabaseException::class, static fn () => $db->table('plan_requests')->insert(['client_id' => $alfa['client_id'], 'plan_id' => 1, 'plan_name' => 'x', 'waiting' => 1, 'user_id' => 1, 'user_name' => 'x']), 'Two at the same time were accepted.');

// Another company has nothing to do with it.
$signIn($beta);
throws(InvalidArgumentException::class, static fn () => (new PlanRequests())->cancel($beta['client_id'], 'x'), 'Cancelled the request of another company.');
check(!str_contains(call(CompanyController::class, 'plan'), 'plan/cancel'), 'Request of another company on the page.');

// The platform sees it and approves, once.
$id = (int) $last()['id'];
$page = call(PlanRequestsController::class, 'index');
check(str_contains($page, "plan-requests/{$id}/approve") && str_contains($page, 'Ana &lt;b&gt;'), 'Request not listed.');
check(isset($decide('approve', $id, str_repeat('a', 501))['errors']['answer']), 'Long message accepted.');
check($decide('approve', $id, 'Welcome')['success'] && $planOf($alfa) === $plans['enterprise'] && $planOf($beta) === $plans['pro'], 'Not approved.');
check($last()['status'] === 'approved' && $last()['waiting'] === null && $last()['decided_by'] === 'Root', 'Decision not saved.');
check($mailer->take() === ['alfa@example.test plan.approved'], 'The company was not told.');
check($decide('approve', $id)['message'] === lang('Billing.request_gone') && !$decide('refuseRequest', $id)['success'], 'Decided twice.');

// Refused: the plan stays, and the company sees why.
$signIn($alfa);
$ask('starter');
$id = (int) $last()['id'];
$mailer->take();
$db->table('plan_modules')->where('plan_id', $plans['starter'])->where('module_key', 'catalog')->delete();
service('modules')->reset();
$effects = (new PlanRequests())->effects($alfa['client_id'], $plans['enterprise'], $db->table('plans')->where('id', $plans['starter'])->get()->getRowArray() + []);
check(in_array(service('modules')->all()['catalog']->name(), $effects['modules'], true), 'Lost modules are not shown.');
$effects = (new PlanRequests())->effects($alfa['client_id'], null, ['id' => $plans['starter'], 'max_users' => 1, 'max_storage_mb' => 1]);
check($effects['over'] === [], 'A plan that is exactly full is not above it.');
check($decide('refuseRequest', $id, 'Pay <first>')['success'] && $planOf($alfa) === $plans['enterprise'], 'A refused request changed the plan.');
check(str_contains(call(CompanyController::class, 'plan'), 'Pay &lt;first&gt;'), 'The reason is not shown.');
check($mailer->take() === ['alfa@example.test plan.refused'], 'Refusal not told.');

// Cancelled by the company.
$ask('starter');
(new PlanRequests())->cancel($alfa['client_id'], 'Ana');
check($last()['status'] === 'cancelled' && !$decide('approve', (int) $last()['id'])['success'], 'A cancelled request was approved.');

// A plan withdrawn meanwhile: nothing changes and it keeps waiting.
$ask('starter');
$id = (int) $last()['id'];
$db->table('plans')->where('id', $plans['starter'])->update(['is_active' => 0]);
check($decide('approve', $id)['message'] === lang('Billing.request_stale'), 'Withdrawn plan approved.');
check($last()['status'] === 'pending' && $planOf($alfa) === $plans['enterprise'], 'A failed approval left something changed.');
$db->table('plans')->where('id', $plans['starter'])->update(['is_active' => 1]);

// Changed in the page of the company: the request is answered too.
$mailer->take();
$company = $db->table('clients')->where('id', $alfa['client_id'])->get()->getRowArray();
$saved = $run(CompaniesController::class, 'update', ['name' => 'Alfa', 'country' => (string) $company['country'], 'plan_id' => (string) $plans['starter']], [$alfa['client_id']]);
check($saved['success'] && $last()['status'] === 'approved' && $mailer->take() === ['alfa@example.test plan.approved'], 'Request left waiting.');

$actions = array_column($db->table('audit_logs')->where('client_id', $alfa['client_id'])->get()->getResultArray(), 'action');
check(array_diff(['plan_requested', 'plan_changed', 'plan_request_refused', 'plan_request_cancelled'], $actions) === [], 'Not in the action log.');
foreach (['platform.plan_requested', 'plan.approved', 'plan.refused'] as $slug) {
    check($db->table('email_templates')->where('slug', $slug)->countAllResults() === 6, "Missing languages: {$slug}");
}
// A company whose plan ended can still ask for another.
check(in_array('settings/company/plan/*', config(Config\Plans::class)->allowedInReadOnly, true), 'Blocked after the end of the plan.');
echo "Plan requests: OK\n";
