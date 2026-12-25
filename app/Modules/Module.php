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

    /**
     * What a new company has to do first (see App\Services\SetupSteps).
     *
     * @return list<array{key: string, title: string, help: string, icon: string, path: string, permission: string, order: int, done: callable(): bool}>
     */
    public function setup(): array
    {
        return [];
    }

    /**
     * What the search at the top finds (see App\Services\Search). The first column is the title and the second its detail.
     *
     * @return list<array{name: string, icon: string, permission: string, model: class-string<\App\Models\TenantModel>, columns: list<string>, url: callable(array): string}>
     */
    public function search(): array
    {
        return [];
    }

    /**
     * Records that each plan can limit (see App\Services\Plans\PlanLimits).
     *
     * @return array<string, array{name: string, icon: string, model: class-string<\App\Models\TenantModel>}>
     */
    public function limits(): array
    {
        return [];
    }

    /**
     * Topics of the help manual, with their texts in the language file {Folder}Help (see App\Services\Manual).
     *
     * @return array<string, array{paths: list<string>, permission: string|null, icon: string}> The first path is the one to open
     */
    public function help(): array
    {
        return [];
    }

    /** Name of its folder, and of its language file. */
    final public function folder(): string
    {
        return basename(str_replace('\\', '/', substr(static::class, 0, (int) strrpos(static::class, '\\'))));
    }

    /** A step that is done when there is a record. @param class-string<\App\Models\TenantModel> $model */
    protected function setupStep(string $key, string $path, string $permission, string $icon, int $order, string $model, array $where = []): array
    {
        $file = $this->folder();

        return [
            'key' => $key,
            'title' => lang("{$file}.setup_{$key}"),
            'help' => lang("{$file}.setup_{$key}_help"),
            'icon' => $icon,
            'path' => $path,
            'permission' => $permission,
            'order' => $order,
            'done' => static fn (): bool => model($model, false)->where($where)->countAllResults() > 0,
        ];
    }

    /** @return class-string<DashboardPart>|null What it shows in the dashboard. */
    public function dashboard(): ?string
    {
        return null;
    }

    /** Place in the menus: the lowest first. */
    public function position(): int
    {
        return 100;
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
