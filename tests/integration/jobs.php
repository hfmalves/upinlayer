<?php

/** Run: php tests/integration/jobs.php. Background jobs, queued emails and daily jobs. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\JobsController;
use App\Jobs\CleanData;
use App\Jobs\Job;
use App\Jobs\NotifyInvoices;
use App\Jobs\NotifyPlans;
use App\Jobs\SendEmail;
use App\Services\Jobs\EmailQueue;
use App\Services\Platform\TenantProvisioner;
use App\Services\UserInvitationService;

final class ProbeJob implements Job
{
    public static array $runs = [];
    public static bool $fails = false;

    public function handle(array $payload): void
    {
        self::$runs[] = [service('tenantContext')->currentId(), $payload];
        if (self::$fails) {
            throw new RuntimeException('Expected failure.');
        }
    }
}

$mailer = new class () {
    public array $messages = [];
    public bool $works = true;

    public function send($to, $slug, array $data = [], ?int $clientId = null, ?string $locale = null): bool
    {
        if ($this->works) {
            $this->messages[] = compact('to', 'slug', 'data', 'clientId', 'locale');
        }

        return $this->works;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
config(Config\Logger::class)->threshold = 0;
Config\Services::resetSingle('logger');
$queue = service('jobs');
$jobs = static fn (): array => $db->table('jobs')->orderBy('id')->get()->getResultArray();
$encryption = config(Config\Encryption::class);

// Without a key nothing readable is ever stored.
$encryption->key = '';
throws(RuntimeException::class, static fn () => $queue->dispatch(ProbeJob::class, ['a' => 1]), 'Stored without a key.');
check($jobs() === [], 'Job was stored without a key.');
$encryption->key = random_bytes(32);
throws(InvalidArgumentException::class, static fn () => $queue->dispatch(stdClass::class), 'Unknown job accepted.');

// Order, data and company.
$queue->dispatch(ProbeJob::class, ['link' => 'secret-link'], 7);
$queue->dispatch(ProbeJob::class);
check(!str_contains(json_encode($jobs()), 'secret-link'), 'Job data is readable in the database.');
check($queue->runNext() && $queue->runNext() && !$queue->runNext(), 'Jobs were not run.');
check(ProbeJob::$runs === [[7, ['link' => 'secret-link']], [null, []]], 'Job ran with the wrong data or company.');
check($jobs() === [] && service('tenantContext')->currentId() === null, 'Finished job or its company remained.');

// Failures: wait before each attempt, then stay for the platform.
ProbeJob::$fails = true;
$id = $queue->dispatch(ProbeJob::class);
for ($attempt = 1; $attempt <= 5; $attempt++) {
    check($queue->runNext(), 'Attempt is missing: ' . $attempt);
    check(!$queue->runNext(), 'Job was repeated without waiting.');
    $row = $jobs()[0];
    check((int) $row['attempts'] === $attempt, 'Attempts are not counted.');
    check($row['status'] === ($attempt < 5 ? 'pending' : 'failed'), 'Wrong state after attempt ' . $attempt);
    $db->table('jobs')->where('id', $id)->update(['available_at' => '2020-01-01 00:00:00']);
}
check(!$queue->runNext() && $row['last_error'] === 'Expected failure.', 'Failed job ran again or has no error.');
$page = call(JobsController::class, 'index');
check(str_contains($page, 'Expected failure.') && str_contains($page, "/admin/jobs/{$id}/retry"), 'Failure is not shown.');
ProbeJob::$fails = false;
call(JobsController::class, 'retry', [], [$id]);
check($queue->runNext() && $jobs() === [], 'Failed job was not repeated.');

// A worker that stopped halfway.
$id = $queue->dispatch(ProbeJob::class);
$reserve = static fn (int $seconds) => $db
    ->table('jobs')
    ->where('id', $id)
    ->update(['status' => 'running', 'attempts' => 1, 'reserved_at' => date('Y-m-d H:i:s', time() - $seconds)]);
$reserve(60);
check(!$queue->runNext(), 'Job of another worker was taken.');
$reserve(1000);
$queue->runNext();
check($jobs()[0]['status'] === 'pending', 'Interrupted job was lost.');
check(!$queue->discard($id), 'Waiting job was discarded.');
$db->table('jobs')->emptyTable();

// Emails: at once without a worker, queued with one.
$emails = new EmailQueue();
check(!$queue->isReady(), 'Worker looks active before running.');
check($emails->send('a@example.test', 'auth.unblocked', ['user_name' => 'A'], null, 'fr'), 'Email was not sent.');
check(count($mailer->messages) === 1 && $jobs() === [], 'Email was queued without a worker.');
$queue->markWorker();
check($queue->isReady(), 'Active worker was not noticed.');
check($emails->send('b@example.test', 'auth.unblocked', ['user_name' => 'B'], 7, 'fr'), 'Email was not queued.');
check(count($mailer->messages) === 1 && count($jobs()) === 1, 'Page waited for the email.');
$mailer->works = false;
$queue->runNext();
check($jobs()[0]['status'] === 'pending', 'Refused email was lost.');
$mailer->works = true;
$db->table('jobs')->where('id >', 0)->update(['available_at' => '2020-01-01 00:00:00']);
$queue->runNext();
$message = end($mailer->messages);
check([$message['to'], $message['clientId'], $message['locale']] === ['b@example.test', 7, 'fr'], 'Email changed in the queue.');

$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$account = (new TenantProvisioner($db))->create(
    ['name' => 'First', 'plan_id' => $planId],
    ['name' => 'Ana', 'email' => 'ana@example.test'],
);
request();
$before = count($mailer->messages);
$error = (new UserInvitationService())->send($account['client_id'], $account['user_id']);
check($error === null && count($mailer->messages) === $before, 'Invitation did not use the queue.');
check($jobs()[0]['job'] === SendEmail::class && !str_contains($jobs()[0]['payload'], 'token='), 'Link is readable.');
$queue->runNext();
check(end($mailer->messages)['slug'] === 'auth.invite_user', 'Invitation was not sent.');
$encryption->key = '';
check(!$queue->isReady(), 'Queue is used without a key.');
$encryption->key = random_bytes(32);
$db->table('task_runs')->where('name', 'worker')->update(['last_run_at' => date('Y-m-d H:i:s', time() - 600)]);
check(!$queue->isReady(), 'Stopped worker looks active.');

// Daily jobs: once a day, after the time chosen. The backup is only for MySQL.
config(Config\Jobs::class)->daily = array_values(array_diff(config(Config\Jobs::class)->daily, [App\Jobs\BackupData::class]));
config(Config\Jobs::class)->dailyAt = '23:59';
$early = date('H:i:s') < '23:59:00' ? $queue->dispatchDaily() : 0;
check($early === 0, 'Daily jobs ran too early.');
config(Config\Jobs::class)->dailyAt = '00:00';
check($queue->dispatchDaily() >= 3 && $queue->dispatchDaily() === 0, 'Daily jobs are missing or repeated.');
check(array_slice(array_column($jobs(), 'job'), 0, 3) === [NotifyPlans::class, NotifyInvoices::class, CleanData::class], 'Wrong daily jobs.');
$db->table('clients')->where('id', $account['client_id'])->update(['plan_end_date' => date('Y-m-d')]);
while ($queue->runNext());
check(end($mailer->messages)['slug'] === 'plan.ending' && $jobs() === [], 'Daily plan notice was not sent.');
$db->table('task_runs')->where('name', CleanData::class)->update([
    'last_run_at' => date('Y-m-d H:i:s', time() - 86400),
]);
check($queue->dispatchDaily() === 1, 'Daily job did not run on the next day.');
check(!str_contains(call(JobsController::class, 'index'), 'Jobs.names'), 'Job without a name.');

echo 'PASS: queue, attempts, encrypted data, emails and daily jobs.' . PHP_EOL;
ob_end_flush();
