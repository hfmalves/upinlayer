<?php

namespace App\Services\Plans;

use App\Models\Clients\ClientsModel;
use App\Models\Plans\PlanRequestsModel;
use App\Models\Plans\PlansModel;
use App\Models\Platform\PlatformAdminsModel;
use App\Services\Jobs\EmailQueue;
use App\Services\PlanUpgradeService;
use App\Services\PlanUsageService;
use App\Services\Platform\OwnerNotices;
use InvalidArgumentException;

/**
 * A company asks for another plan and the platform approves or refuses. The plan only changes with the approval.
 *
 * Every refusal is an InvalidArgumentException whose message is a key of Billing.
 */
final class PlanRequests
{
    /** @param array{id: int|string, name: string} $user Who is asking */
    public function ask(int $clientId, int $planId, array $user): int
    {
        $company = model(ClientsModel::class)->where('deleted_at', null)->find($clientId);
        $target = model(PlansModel::class)->find($planId);
        $current = $company && $company['plan_id'] ? model(PlansModel::class)->find((int) $company['plan_id']) : null;
        if (!$company || !$target || !(new PlanUpgradeService())->canChange($current, $target)) {
            throw new InvalidArgumentException('invalid_upgrade');
        }
        if ($this->waiting($clientId)) {
            throw new InvalidArgumentException('request_exists');
        }
        // Two people asking at the same time: the unique key of the table refuses the second.
        $id = (int) $this->requests($clientId)->insert([
            'client_id' => $clientId,
            'from_plan' => $current['name'] ?? null,
            'plan_id' => $planId,
            'plan_name' => $target['name'],
            'status' => 'pending',
            'waiting' => 1,
            'user_id' => (int) $user['id'],
            'user_name' => $user['name'],
        ], true);
        $this->record('plan_requested', $clientId, $current['name'] ?? null, $target['name'], $company['name']);
        $this->tellPlatform($company, $current['name'] ?? '—', $target['name'], $user['name']);

        return $id;
    }

    public function waiting(int $clientId): ?array
    {
        return $this->requests($clientId)->where('status', 'pending')->first();
    }

    /** The company gives up. */
    public function cancel(int $clientId, string $by): void
    {
        $request = $this->waiting($clientId) ?? throw new InvalidArgumentException('request_gone');
        $this->close($request, 'cancelled', $by);
        $this->record('plan_request_cancelled', $clientId, $request['from_plan'], $request['plan_name']);
    }

    /** @return bool Whether an owner could be told. */
    public function approve(int $id, string $by, string $answer = ''): bool
    {
        $request = $this->find($id);
        $db = db_connect();
        $db->transBegin();
        try {
            // Closed first: of two administrators deciding at once, only one gets through.
            $this->close($request, 'approved', $by, $answer);
            (new PlanUpgradeService())->upgrade((int) $request['client_id'], (int) $request['plan_id']);
            if (!$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('Plan approval failed.');
            }
        } catch (\Throwable $error) {
            $db->transRollback();
            // The plan was withdrawn, or the company already has it.
            throw $error instanceof InvalidArgumentException && $error->getMessage() === 'invalid_upgrade'
                ? new InvalidArgumentException('request_stale')
                : $error;
        }

        return $this->tellCompany($request, 'approved', $answer);
    }

    /** @return bool Whether an owner could be told. */
    public function refuse(int $id, string $by, string $answer = ''): bool
    {
        $request = $this->find($id);
        $this->close($request, 'refused', $by, $answer);
        $this->record('plan_request_refused', (int) $request['client_id'], $request['from_plan'], $request['plan_name']);

        return $this->tellCompany($request, 'refused', $answer);
    }

    /** The platform changed the plan in the page of the company: a request for that same plan is answered. */
    public function settle(int $clientId, int $planId, string $by): void
    {
        $request = $this->waiting($clientId);
        if ($request && (int) $request['plan_id'] === $planId) {
            $this->close($request, 'approved', $by);
            $this->tellCompany($request, 'approved', '');
        }
    }

    /**
     * What the company loses or exceeds with the new plan.
     *
     * @return array{over: list<string>, modules: list<string>} Kinds above the limits and names of modules
     */
    public function effects(int $clientId, ?int $currentId, array $target): array
    {
        $byPlan = service('modules')->byPlan();
        $all = service('modules')->all();
        $new = $byPlan[(int) $target['id']] ?? [];
        $names = ['users' => lang('Admin/SettingsNavigation.limit_users'), 'storage' => lang('Admin/SettingsNavigation.limit_storage')]
            + array_column(array_map(static fn (string $key, array $kind): array => [$key, $kind['name']], array_keys(PlanLimits::kinds()), PlanLimits::kinds()), 1, 0);
        $over = [];
        foreach ((new PlanUsageService())->forClient($clientId, $target) as $key => $usage) {
            // A module that is not in the new plan is already in the other list.
            $module = strstr($key, '.', true);
            if ($usage['limit'] > 0 && $usage['used'] > $usage['limit'] && ($module === false || in_array($module, $new, true))) {
                $over[] = $names[$key];
            }
        }
        $lost = array_intersect_key($all, array_flip(array_diff($byPlan[(int) $currentId] ?? [], $new)));

        return ['over' => $over, 'modules' => array_values(array_map(static fn ($module): string => $module->name(), $lost))];
    }

    private function requests(int $clientId): PlanRequestsModel
    {
        return model(PlanRequestsModel::class, false)->forTenant($clientId);
    }

    /** Any company: only the platform decides. */
    private function find(int $id): array
    {
        return model(PlanRequestsModel::class, false)->acrossTenants()->where('status', 'pending')->find($id) ?? throw new InvalidArgumentException('request_gone');
    }

    /** Only when it is still waiting. */
    private function close(array $request, string $status, string $by, string $answer = ''): void
    {
        $this->requests((int) $request['client_id'])->where('id', $request['id'])->where('status', 'pending')->update(null, [
            'status' => $status,
            'waiting' => null,
            'answer' => $answer === '' ? null : $answer,
            'decided_by' => $by,
            'decided_at' => date('Y-m-d H:i:s'),
        ]);
        if (db_connect()->affectedRows() !== 1) {
            throw new InvalidArgumentException('request_gone');
        }
    }

    private function record(string $action, int $clientId, ?string $from, string $to, ?string $label = null): void
    {
        $label ??= model(ClientsModel::class)->find($clientId)['name'] ?? null;
        service('audit')->record($action, 'clients', $clientId, ['plan_id' => [$from, $to]], $label, $clientId);
    }

    private function tellPlatform(array $company, string $from, string $to, string $user): void
    {
        foreach (model(PlatformAdminsModel::class)->where('status', 1)->findAll() as $admin) {
            try {
                (new EmailQueue())->send($admin['email'], 'platform.plan_requested', [
                    'user_name' => esc($admin['name']),
                    'company_name' => esc($company['name']),
                    'requested_by' => esc($user),
                    'current_plan' => esc($from),
                    'plan_name' => esc($to),
                    'link' => service('domains')->url('admin/plan-requests', null),
                ], null, config(\Config\App::class)->defaultLocale);
            } catch (\Throwable $error) {
                log_message('error', 'Plan request notice failed: {message}', ['message' => $error->getMessage()]);
            }
        }
    }

    private function tellCompany(array $request, string $status, string $answer): bool
    {
        $clientId = (int) $request['client_id'];
        try {
            return (new OwnerNotices())->send(
                model(ClientsModel::class)->find($clientId),
                'plan.' . $status,
                [
                    'plan_name' => esc($request['plan_name']),
                    'message' => nl2br(esc($answer)),
                    'link' => service('domains')->url('settings/company/plan', $clientId),
                ],
                ['Plan.request_' . $status, [$request['plan_name']], $status === 'approved' ? 'bi-check-circle' : 'bi-x-circle'],
            );
        } catch (\Throwable $error) {
            // The decision is already saved.
            log_message('error', 'Plan decision notice failed: {message}', ['message' => $error->getMessage()]);

            return false;
        }
    }
}
