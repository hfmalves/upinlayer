<?php

namespace App\Services;

use App\Models\Settings\Company\SettingsCompanyModel;
use App\Models\Users\UsersModel;

/**
 * First steps of a new company, in order. Whether one is done comes from the data itself, so nothing has to be ticked.
 * The modules add their own in Module::setup().
 */
final class SetupSteps
{
    private ?array $company = null;

    /** @return list<array{key: string, title: string, help: string, icon: string, url: string, done: bool, skipped: bool}> */
    public function all(): array
    {
        $steps = [
            [
                'key' => 'company',
                'title' => lang('Setup.company'),
                'help' => lang('Setup.company_help'),
                'icon' => 'bi-buildings',
                'path' => 'settings/company',
                'permission' => 'settings.company.update',
                'order' => 10,
                'done' => fn (): bool => !empty($this->company()['tax_number']) && !empty($this->company()['address']),
            ],
            [
                'key' => 'team',
                'title' => lang('Setup.team'),
                'help' => lang('Setup.team_help'),
                'icon' => 'bi-people',
                'path' => 'settings/users',
                'permission' => 'settings.users.create',
                'order' => 90,
                'done' => static fn (): bool => model(UsersModel::class)->where(['client_id' => current_tenant_id(), 'deleted_at' => null])->countAllResults() > 1,
            ],
        ];
        foreach (service('modules')->enabledFor((int) current_tenant_id()) as $key) {
            foreach (service('modules')->all()[$key]->setup() as $step) {
                $steps[] = ['key' => $key . '.' . $step['key']] + $step;
            }
        }
        usort($steps, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
        $skipped = $this->state()['skipped'];
        $result = [];
        foreach ($steps as $step) {
            if (auth_can($step['permission'])) {
                $result[] = ['url' => site_url($step['path']), 'done' => $step['done'](), 'skipped' => in_array($step['key'], $skipped, true)]
                    + array_intersect_key($step, ['key' => 1, 'title' => 1, 'help' => 1, 'icon' => 1]);
            }
        }

        return $result;
    }

    /** What the first page shows, or null when there is nothing left or it was hidden. @return array{done: int, total: int, next: list<array>}|null */
    public function pending(): ?array
    {
        if (!auth_can('settings.company.update') || $this->state()['hidden']) {
            return null;
        }
        $steps = $this->all();
        $next = array_values(array_filter($steps, static fn (array $step): bool => !$step['done'] && !$step['skipped']));

        return $next === [] ? null : ['done' => count($steps) - count($next), 'total' => count($steps), 'next' => $next];
    }

    public function isHidden(): bool
    {
        return $this->state()['hidden'];
    }

    public function hide(bool $hidden): void
    {
        $this->save(['hidden' => $hidden] + $this->state());
    }

    /** @return bool False when there is no such step. */
    public function skip(string $key, bool $skip): bool
    {
        if (!in_array($key, array_column($this->all(), 'key'), true)) {
            return false;
        }
        $state = $this->state();
        $state['skipped'] = array_values(array_diff($state['skipped'], [$key]));
        if ($skip) {
            $state['skipped'][] = $key;
        }
        $this->save($state);

        return true;
    }

    /** @return array{hidden: bool, skipped: list<string>} */
    private function state(): array
    {
        $state = json_decode((string) ($this->company()['setup'] ?? ''), true);

        return ['hidden' => (bool) ($state['hidden'] ?? false), 'skipped' => array_values((array) ($state['skipped'] ?? []))];
    }

    private function save(array $state): void
    {
        $data = ['setup' => json_encode($state)];
        $id = $this->company()['id'] ?? null;
        $id === null ? model(SettingsCompanyModel::class, false)->insert($data) : model(SettingsCompanyModel::class, false)->update($id, $data);
        $this->company = null;
    }

    private function company(): array
    {
        return $this->company ??= model(SettingsCompanyModel::class, false)->first() ?? [];
    }
}
