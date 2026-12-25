<?php

namespace App\Controllers\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Plans\PlansModel;
use App\Services\PlanUsageService;
use App\Services\Plans\PlanLimits;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Prices, limits and modules of each plan. */
class PlansController extends PlatformController
{
    private const FEATURES = ['has_custom_domain', 'has_automation', 'has_priority_support'];

    public function index()
    {
        $companies = model(ClientsModel::class)
            ->select('plan_id, COUNT(*) AS total')
            ->where('deleted_at', null)
            ->groupBy('plan_id')
            ->findAll();

        return view('platform/plans/index', [
            'title' => lang('Platform.plans'),
            'plans' => $this->plans(),
            'modules' => service('modules')->all(),
            'enabled' => service('modules')->byPlan(),
            'companies' => array_column($companies, 'total', 'plan_id'),
        ]);
    }

    public function edit(int $id)
    {
        $plan = $this->plan($id);

        return view('platform/plans/edit', [
            'title' => $plan['name'],
            'plan' => $plan,
            'features' => self::FEATURES,
            'kinds' => PlanLimits::kinds(),
            'limits' => PlanLimits::of($plan),
            'companies' => model(ClientsModel::class)->where('plan_id', $id)->where('deleted_at', null)->countAllResults(),
        ]);
    }

    public function save(int $id)
    {
        $plan = $this->plan($id);
        $page = 'admin/plans/' . $id;
        $input = [];
        foreach (['name', 'description', 'price_monthly', 'price_yearly', 'currency', 'max_users', 'max_storage_mb'] as $field) {
            $input[$field] = trim((string) $this->request->getPost($field));
        }
        $input['currency'] = strtoupper($input['currency']);
        foreach ([...self::FEATURES, 'is_active'] as $field) {
            $input[$field] = $this->request->getPost($field) === '1' ? 1 : 0;
        }
        $price = 'required|regex_match[/\A\d{1,8}(\.\d{1,2})?\z/]';
        $limit = 'required|is_natural|less_than_equal_to[100000000]';
        $rules = [
            'name' => 'required|max_length[100]',
            'description' => 'permit_empty|max_length[500]',
            'price_monthly' => $price,
            'price_yearly' => $price,
            'currency' => 'required|regex_match[/\A[A-Z]{3}\z/]',
            'max_users' => $limit,
            'max_storage_mb' => $limit,
        ];
        if (!$this->validateData($input, $rules)) {
            $labels = array_combine(array_keys($rules), array_keys($rules));
            $errors = $this->fieldErrors(array_map(static fn (string $key): string => 'Platform.' . $key, $labels));

            return $this->refuse($page, implode(' ', $errors), $input, $errors);
        }
        $limits = PlanLimits::of($plan);
        $posted = $this->request->getPost('limits');
        $errors = [];
        foreach (is_array($posted) ? array_intersect_key($posted, PlanLimits::kinds()) : [] as $kind => $value) {
            if (!is_string($value) || !preg_match('/\A\d{1,8}\z/', $value)) {
                $errors["limits[{$kind}]"] = lang('Common.check_field', [PlanLimits::kinds()[$kind]['name']]);
                continue;
            }
            $limits[$kind] = (int) $value;
        }
        if ($errors) {
            return $this->refuse($page, implode(' ', $errors), $input, $errors);
        }
        $input['limits'] = json_encode($limits);
        if (!$input['is_active'] && $this->isLastActive($id)) {
            return $this->refuse($page, lang('Platform.last_active_plan'), $input);
        }
        foreach (['price_monthly', 'price_yearly'] as $field) {
            $plan[$field] = number_format((float) $plan[$field], 2, '.', '');
            $input[$field] = number_format((float) $input[$field], 2, '.', '');
        }
        $input['description'] = $input['description'] ?: null;
        if (!model(PlansModel::class)->update($id, $input)) {
            return $this->refuse($page, lang('Platform.save_error'), $input);
        }
        $changes = service('audit')->diff(['limits' => PlanLimits::text($plan)] + $plan, ['limits' => PlanLimits::text($input)] + $input);
        if ($changes) {
            service('audit')->record('update', 'plans', $id, $changes, $input['name']);
        }
        $message = lang('Platform.saved');
        $over = $this->companiesOverLimit($id, $input);
        if ($over > 0) {
            $message .= ' ' . lang('Platform.over_limit', [$over]);
        }

        return $this->done($page, $message);
    }

    /** Modules included in every plan. */
    public function update()
    {
        $modules = $this->request->getPost('modules');
        $modules = is_array($modules) ? $modules : [];
        $before = service('modules')->byPlan();
        try {
            foreach ($this->plans() as $plan) {
                $keys = $modules[$plan['id']] ?? [];
                service('modules')->savePlan(
                    (int) $plan['id'],
                    is_array($keys) ? array_filter($keys, 'is_string') : [],
                );
            }
            $after = service('modules')->byPlan();
            foreach ($this->plans() as $plan) {
                $changes = service('audit')->diff(
                    ['modules' => $this->names($before[$plan['id']] ?? [])],
                    ['modules' => $this->names($after[$plan['id']] ?? [])],
                );
                if ($changes) {
                    service('audit')->record('update', 'plans', (int) $plan['id'], $changes, $plan['name']);
                }
            }
        } catch (\Throwable $error) {
            log_message('error', 'Plan modules save failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse('admin/plans', lang('Platform.save_error'));
        }

        return $this->done('admin/plans', lang('Platform.saved'));
    }

    private function plan(int $id): array
    {
        return model(PlansModel::class)->where('deleted_at', null)->find($id) ??
            throw PageNotFoundException::forPageNotFound();
    }

    /** New companies need at least one plan to choose. */
    private function isLastActive(int $id): bool
    {
        return model(PlansModel::class)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->where('id !=', $id)
            ->countAllResults() === 0;
    }

    /** Nothing is removed from companies above a new limit, but they cannot add more. */
    private function companiesOverLimit(int $id, array $limits): int
    {
        $usage = new PlanUsageService();
        $total = 0;
        foreach (model(ClientsModel::class)->directory(['plan' => $id])->findAll() as $company) {
            foreach ($usage->forClient((int) $company['id'], $limits) as $metric) {
                if ($metric['limit'] > 0 && $metric['used'] > $metric['limit']) {
                    $total++;
                    break;
                }
            }
        }

        return $total;
    }

    private function names(array $keys): string
    {
        sort($keys);

        return implode(', ', $keys);
    }

    private function plans(): array
    {
        return model(PlansModel::class)->where('deleted_at', null)->orderBy('sort_order')->findAll();
    }
}
