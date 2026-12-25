<?php

namespace App\Services\Plans;

use App\Models\TenantModel;

/** How many records of each kind a plan allows. The kinds come from the modules; 0 has no limit. */
final class PlanLimits
{
    /** @return array<string, array{name: string, icon: string, model: class-string<TenantModel>}> By "module.kind". */
    public static function kinds(?array $modules = null): array
    {
        $kinds = [];
        foreach (service('modules')->all() as $key => $module) {
            foreach ($modules === null || in_array($key, $modules, true) ? $module->limits() : [] as $kind => $limit) {
                $kinds["{$key}.{$kind}"] = $limit;
            }
        }

        return $kinds;
    }

    /** @return array<string, int> Limits of a row of plans. */
    public static function of(array $plan): array
    {
        $saved = json_decode((string) ($plan['limits'] ?? ''), true);

        return array_map(intval(...), (is_array($saved) ? $saved : []) + array_fill_keys(array_keys(self::kinds()), 0));
    }

    /** @return array<string, int> Records of the company, of the kinds in its plan. */
    public static function used(int $client): array
    {
        return array_map(
            static fn (array $kind): int => model($kind['model'], false)->forTenant($client)->countAllResults(),
            self::kinds(service('modules')->enabledFor($client)),
        );
    }

    /** Why the company in use cannot create more, or null when it can. @param class-string<TenantModel> $model */
    public static function refuses(string $model, int $more = 1): ?string
    {
        foreach (self::kinds() as $key => $kind) {
            if ($kind['model'] !== $model) {
                continue;
            }
            $plan = db_connect()->table('clients c')->select('p.limits')->join('plans p', 'p.id = c.plan_id')
                ->where('c.id', service('tenantContext')->clientId())->get()->getRowArray();
            $limit = self::of($plan ?? [])[$key];
            if ($limit > 0 && model($model, false)->countAllResults() + $more > $limit) {
                return lang('Billing.limit_refused', [$kind['name'], $limit]);
            }
        }

        return null;
    }

    /** "Produtos: 25 · Fornecedores: 5", for the lists and the action log. */
    public static function text(array $plan, ?array $modules = null): string
    {
        $limits = self::of($plan);
        $texts = [];
        foreach (self::kinds($modules) as $key => $kind) {
            $texts[] = $kind['name'] . ': ' . ($limits[$key] ?: lang('Billing.unlimited'));
        }

        return implode(' · ', $texts);
    }
}
