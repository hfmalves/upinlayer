<?php

namespace App\Controllers\Dashboard;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Services\SetupSteps;

/** First page of a company: joins what each module of its plan has to show. */
class DashboardController extends BaseController
{
    private const ACTIVITY = 7;
    private const READ = 200;

    public function index(): string
    {
        $health = null;
        $actions = $kpis = $tasks = $cards = [];
        foreach ($this->parts() as $blocks) {
            $health ??= $blocks['health'] ?? null;
            array_push($actions, ...$blocks['actions'] ?? []);
            array_push($kpis, ...$blocks['kpis'] ?? []);
            array_push($tasks, ...$blocks['tasks'] ?? []);
            array_push($cards, ...$blocks['cards'] ?? []);
        }
        if ($kpis !== [] || $tasks !== []) {
            $cards[] = ['type' => 'tasks', 'title' => lang('Dashboard.tasks'), 'size' => 12, 'order' => 5, 'items' => $tasks];
        }
        if (auth_can('settings.audit.view')) {
            $cards[] = $this->activity();
        }
        usort($cards, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return view('dashboard/index', [
            'title' => lang('Admin/Dashboard.page_title'),
            'name' => (string) (auth_user()['name'] ?? ''),
            'setup' => current_tenant_id() ? (new SetupSteps())->pending() : null,
            'health' => $health,
            'actions' => $actions,
            'kpis' => $kpis,
            'pending' => array_sum(array_column($tasks, 'count')),
            'cards' => $cards,
        ]);
    }

    /** @return list<array> */
    private function parts(): array
    {
        $client = (int) current_tenant_id();
        $enabled = $client > 0 ? service('modules')->enabledFor($client) : [];
        $parts = [];
        foreach (service('modules')->all() as $key => $module) {
            $class = in_array($key, $enabled, true) ? $module->dashboard() : null;
            if ($class === null) {
                continue;
            }
            try {
                $parts[] = (new $class())->blocks();
            } catch (\Throwable $error) {
                // One module with a problem does not close the first page of everyone.
                log_message('error', '[dashboard] {module}: {message}', ['module' => $key, 'message' => $error->getMessage()]);
            }
        }

        return $parts;
    }

    private function activity(): array
    {
        $icons = ['create' => ['bi-plus-lg', 'green'], 'update' => ['bi-pencil', 'blue'], 'delete' => ['bi-trash', 'pink']];
        $groups = [];
        // The same action many times in a row, such as an import, is one line.
        foreach (model(AuditLogModel::class, false)->search([])->findAll(self::READ) as $log) {
            $same = $log['actor_name'] . '|' . $log['action'] . '|' . $log['entity'];
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['same'] === $same) {
                $groups[$last]['count']++;
            } elseif (count($groups) === self::ACTIVITY) {
                break;
            } else {
                $groups[] = ['same' => $same, 'count' => 1, 'log' => $log];
            }
        }
        $items = [];
        foreach ($groups as ['count' => $count, 'log' => $log]) {
            $entity = audit_label('entities', $log['entity']);
            $items[] = [
                'icon' => $icons[$log['action']][0] ?? 'bi-dot',
                'tone' => $icons[$log['action']][1] ?? 'grey',
                'title' => $count > 1 ? "{$entity} × {$count}" : (string) ($log['label'] ?: $entity),
                'text' => audit_actor($log, false) . ' · ' . audit_label('actions', $log['action']) . ($count > 1 ? '' : ' · ' . $entity),
                'date' => platform_date($log['created_at'], true),
            ];
        }

        return [
            'type' => 'timeline',
            'title' => lang('Dashboard.activity'),
            'size' => 4,
            'order' => 95,
            'url' => site_url('settings/audit'),
            'items' => $items,
        ];
    }
}
