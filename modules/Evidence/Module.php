<?php

namespace Modules\Evidence;

use App\Modules\Module as BaseModule;
use Modules\Evidence\Models\DocumentModel;
use Modules\Evidence\Jobs\NotifyExpiring;
use Modules\Evidence\Services\Dashboard;

/** Certificates, declarations and tests that prove what is said about a product. */
class Module extends BaseModule
{
    public function key(): string
    {
        return 'evidence';
    }

    public function name(): string
    {
        return lang('Evidence.documents');
    }

    public function description(): string
    {
        return lang('Evidence.module_description');
    }

    public function dashboard(): ?string
    {
        return Dashboard::class;
    }

    public function setup(): array
    {
        return [
            $this->setupStep('documents', 'evidence/documents', 'evidence.documents.create', 'bi-patch-check', 70, DocumentModel::class),
        ];
    }

    public function search(): array
    {
        return [
            [
                'name' => lang('Evidence.documents'),
                'icon' => 'bi-patch-check',
                'permission' => 'evidence.documents.view',
                'model' => DocumentModel::class,
                'columns' => ['name', 'number', 'issuer'],
                'url' => static fn (array $row): string => 'evidence/documents/' . $row['id'],
            ],
        ];
    }

    public function help(): array
    {
        return [
            'documents' => ['paths' => ['evidence/documents'], 'permission' => 'evidence.documents.view', 'icon' => 'bi-patch-check'],
        ];
    }

    public function position(): int
    {
        return 40;
    }

    public function icon(): string
    {
        return 'bi-patch-check';
    }

    public function requires(): array
    {
        return ['catalog', 'traceability'];
    }

    /** Whoever uploads a document is not necessarily who approves it. */
    public function areas(): array
    {
        return ['documents' => lang('Evidence.documents'), 'approvals' => lang('Evidence.approvals')];
    }

    public function menu(): array
    {
        return [
            [
                'path' => 'evidence/documents',
                'label' => lang('Evidence.documents'),
                'permission' => 'evidence.documents.view',
                'icon' => 'bi-patch-check',
            ],
        ];
    }

    public function dailyJobs(): array
    {
        return [NotifyExpiring::class];
    }

    public function entities(): array
    {
        return ['evidence_documents' => lang('Evidence.documents'), 'evidence_links' => lang('Evidence.links')];
    }
}
