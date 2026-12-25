<?php

namespace Modules\Passports;

use App\Modules\Module as BaseModule;
use Modules\Passports\Models\SchemaModel;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Jobs\ReconcileRegistry;
use Modules\Passports\Jobs\RefreshScores;
use Modules\Passports\Services\Dashboard;

/** Digital product passports: what the law asks, what is missing and what is published. */
class Module extends BaseModule
{
    public function key(): string
    {
        return 'passports';
    }

    public function name(): string
    {
        return lang('Passports.module_name');
    }

    public function description(): string
    {
        return lang('Passports.module_description');
    }

    public function dashboard(): ?string
    {
        return Dashboard::class;
    }

    public function setup(): array
    {
        return [
            $this->setupStep('schema', 'passports/schemas', 'passports.schemas.create', 'bi-list-check', 80, SchemaModel::class, ['status' => 'active']),
            $this->setupStep('passport', 'passports/passports', 'passports.passports.create', 'bi-qr-code', 85, PassportModel::class, ['current_version >' => 0]),
        ];
    }

    public function search(): array
    {
        return [
            [
                'name' => lang('Passports.passports'),
                'icon' => 'bi-qr-code',
                'permission' => 'passports.passports.view',
                'model' => PassportModel::class,
                'columns' => ['name', 'uid'],
                'url' => static fn (array $row): string => 'passports/passports/' . $row['id'],
            ],
        ];
    }

    public function limits(): array
    {
        return [
            'passports' => ['name' => lang('Passports.limit_passports'), 'icon' => 'bi-qr-code', 'model' => PassportModel::class],
        ];
    }

    public function help(): array
    {
        return [
            'rules' => ['paths' => ['passports/schemas', 'passports/readiness'], 'permission' => 'passports.schemas.view', 'icon' => 'bi-list-check'],
            'publish' => ['paths' => ['passports/passports'], 'permission' => 'passports.passports.view', 'icon' => 'bi-qr-code'],
            'labels' => ['paths' => ['passports/labels/print', 'passports/labels'], 'permission' => 'passports.passports.view', 'icon' => 'bi-printer'],
        ];
    }

    public function position(): int
    {
        return 60;
    }

    public function icon(): string
    {
        return 'bi-qr-code';
    }

    public function requires(): array
    {
        return ['catalog', 'traceability', 'evidence'];
    }

    public function areas(): array
    {
        return [
            'passports' => lang('Passports.passports'),
            'approvals' => lang('Passports.approvals'),
            'readiness' => lang('Passports.readiness'),
            'schemas' => lang('Passports.schemas'),
            'labels' => lang('Passports.labels'),
        ];
    }

    public function menu(): array
    {
        $links = [];
        foreach (['passports' => 'bi-qr-code', 'readiness' => 'bi-clipboard-check', 'schemas' => 'bi-list-check'] as $area => $icon) {
            $links[] = [
                'path' => 'passports/' . $area,
                'label' => $this->areas()[$area],
                'permission' => "passports.{$area}.view",
                'icon' => $icon,
            ];
        }

        array_splice($links, 1, 0, [[
            'path' => 'passports/labels/print',
            'label' => lang('Passports.print_labels'),
            'permission' => 'passports.passports.view',
            'icon' => 'bi-printer',
        ]]);

        return $links;
    }

    public function dailyJobs(): array
    {
        return [RefreshScores::class, ReconcileRegistry::class];
    }

    public function entities(): array
    {
        return [
            'passports' => lang('Passports.passports'),
            'passport_labels' => lang('Passports.labels'),
            'passport_versions' => lang('Passports.versions'),
            'registry_submissions' => lang('Passports.registry'),
            'passport_schemas' => lang('Passports.schemas'),
            'passport_schema_fields' => lang('Passports.schema_fields'),
        ];
    }
}
