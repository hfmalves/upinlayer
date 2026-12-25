<?php

namespace App\Modules;

/** Description of a module. Each one lives in modules/<Name>/ and is enabled per plan. */
abstract class Module
{
    public const ACTIONS = ['view', 'create', 'update', 'delete'];

    /** Fixed identifier: prefix of its permissions and value kept in the plans. Never change it later. */
    abstract public function key(): string;

    abstract public function name(): string;

    /** @return array<string, string> Areas with permissions: identifier => label. */
    abstract public function areas(): array;

    /** @return list<array{path: string, label: string, permission: string, icon?: string}> Side menu links. */
    abstract public function menu(): array;

    public function description(): string
    {
        return '';
    }

    /** @return array<string, string> Tables shown in the action log: table => label. */
    public function entities(): array
    {
        return [];
    }

    /** @return list<class-string<\App\Jobs\Job>> Jobs that run once a day. */
    public function dailyJobs(): array
    {
        return [];
    }

    /** @return list<class-string<\App\Jobs\Job>> Jobs that run every five minutes, to see if something is due. */
    public function frequentJobs(): array
    {
        return [];
    }

    /** @return list<string> Identifiers of the modules it needs. Without them in the plan it stays off. */
    public function requires(): array
    {
        return [];
    }

    /**
     * What this module shows in the page of a record of another one.
     *
     * @return array<string, list<class-string>> "catalog.products" => controllers that extend PartsController
     */
    public function recordParts(): array
    {
        return [];
    }

    /** @return class-string<DashboardPart>|null What it shows in the dashboard. */
    public function dashboard(): ?string
    {
        return null;
    }

    public function icon(): string
    {
        return 'bi-box';
    }

    /** Permissions as {module}.{area}.{action}, in the format of PermissionCatalog. */
    final public function permissions(): array
    {
        $verbs = ['view' => 'Ver', 'create' => 'Criar', 'update' => 'Editar', 'delete' => 'Eliminar'];
        $result = [];
        foreach ($this->areas() as $area => $label) {
            foreach (self::ACTIONS as $action) {
                $result[] = [
                    'module' => $this->key(),
                    'area' => $area,
                    'action' => $action,
                    'permission_key' => "{$this->key()}.{$area}.{$action}",
                    'name' => $verbs[$action] . ' ' . $label,
                    'description' => $verbs[$action] . ' ' . $label . '.',
                    'sort_order' => count($result) + 1,
                ];
            }
        }

        return $result;
    }
}
