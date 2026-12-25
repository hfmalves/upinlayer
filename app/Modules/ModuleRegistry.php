<?php

namespace App\Modules;

use App\Services\Access\PermissionCatalog;

/** Installed modules (folders in modules/) and the ones included in the plan of each company. */
class ModuleRegistry
{
    /** @var array<string, Module>|null */
    private ?array $modules = null;

    /** @var array<int, list<string>> */
    private array $enabled = [];

    /** @return array<string, Module> */
    public function all(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }
        $modules = [];
        foreach (array_keys(service('autoloader')->getNamespace()) as $namespace) {
            $class = $namespace . '\\Module';
            if (!str_starts_with($namespace, 'Modules\\') || !is_subclass_of($class, Module::class)) {
                continue;
            }
            $module = new $class();
            if (isset($modules[$module->key()]) || in_array($module->key(), PermissionCatalog::baseModules(), true)) {
                throw new \LogicException('Module identifier already in use: ' . $module->key());
            }
            $modules[$module->key()] = $module;
        }
        uasort($modules, static fn (Module $a, Module $b): int => [$a->position(), $a->key()] <=> [$b->position(), $b->key()]);

        return $this->modules = $modules;
    }

    /** Module that owns a class, or null for the classes of the base. */
    public function ofClass(string $class): ?Module
    {
        foreach ($this->all() as $module) {
            if (str_starts_with(ltrim($class, '\\'), substr($module::class, 0, -strlen('Module')))) {
                return $module;
            }
        }

        return null;
    }

    /** @return list<string> Identifiers included in the plan of the company. */
    public function enabledFor(int $clientId): array
    {
        if ($clientId < 1 || $this->all() === []) {
            return [];
        }

        return $this->enabled[$clientId] ??= $this->withRequired(
            array_values(
                array_intersect(
                    array_keys($this->all()),
                    array_column(
                        db_connect()
                            ->table('plan_modules pm')
                            ->select('pm.module_key')
                            ->join('clients c', 'c.plan_id = pm.plan_id')
                            ->where('c.id', $clientId)
                            ->get()
                            ->getResultArray(),
                        'module_key',
                    ),
                ),
            ),
        );
    }

    /** Leaves out the modules that need another one which is not included. */
    private function withRequired(array $keys): array
    {
        $ready = array_values(
            array_filter($keys, fn (string $key): bool => array_diff($this->all()[$key]->requires(), $keys) === []),
        );

        return $ready === $keys ? $keys : $this->withRequired($ready);
    }

    public function isEnabled(string $key, ?int $clientId = null): bool
    {
        return in_array($key, $this->enabledFor($clientId ?? (int) current_tenant_id()), true);
    }

    /** @return list<string> Values of settings_permissions.module that the company may see and assign. */
    public function permissionModules(int $clientId): array
    {
        return [...PermissionCatalog::baseModules(), ...$this->enabledFor($clientId)];
    }

    /** Removes the permissions of installed modules that are not in the plan. */
    public function filterPermissions(array $permissions, int $clientId): array
    {
        $blocked = array_diff(array_keys($this->all()), $this->enabledFor($clientId));
        if ($blocked === []) {
            return $permissions;
        }

        return array_filter(
            $permissions,
            static fn (string $key): bool => !in_array(strstr($key, '.', true), $blocked, true),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /** @return array<int, list<string>> Identifiers by plan. */
    public function byPlan(): array
    {
        $result = [];
        foreach (db_connect()->table('plan_modules')->get()->getResultArray() as $row) {
            $result[(int) $row['plan_id']][] = $row['module_key'];
        }

        return $result;
    }

    /** Replaces the modules of a plan. Unknown identifiers are ignored. */
    public function savePlan(int $planId, array $keys): void
    {
        $installed = array_keys($this->all());
        if ($installed === []) {
            return;
        }
        $db = db_connect();
        $db->transException(true)->transStart();
        $db->table('plan_modules')->where('plan_id', $planId)->whereIn('module_key', $installed)->delete();
        foreach (array_intersect($installed, $keys) as $key) {
            $db->table('plan_modules')->insert(['plan_id' => $planId, 'module_key' => $key]);
        }
        $db->transComplete();
        $this->reset();
    }

    /** Forgets what was read, after changing a plan or installing a module. */
    public function reset(): void
    {
        $this->modules = null;
        $this->enabled = [];
    }
}
