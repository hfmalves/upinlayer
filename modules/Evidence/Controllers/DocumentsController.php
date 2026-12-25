<?php

namespace Modules\Evidence\Controllers;

use App\Models\Files\FilesModel;
use App\Services\Files\FileException;
use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Models\SupplierModel;
use Modules\Evidence\Models\DocumentModel;

class DocumentsController extends RecordsController
{
    protected const MODULE = 'evidence';
    protected const AREA = 'documents';
    protected const MODEL = DocumentModel::class;
    protected const PARTS = [LinksController::class];

    protected function fields(): array
    {
        $date = ['type' => 'date', 'rules' => ['valid_date[Y-m-d]'], 'list' => true];

        return [
            'name' => ['max' => 190, 'required' => true, 'list' => true],
            'type' => [
                'type' => 'select',
                'options' => $this->labels('type', ['certificate', 'declaration', 'test', 'invoice', 'other']),
                'required' => true,
                'default' => 'certificate',
                'list' => true,
            ],
            'number' => ['max' => 100, 'list' => true],
            'issuer' => ['max' => 190, 'list' => true],
            'supplier_id' => [
                'type' => 'select',
                'model' => SupplierModel::class,
                'options' => $this->choices(SupplierModel::class, 'legal_name'),
            ],
            'issued_at' => ['list' => false] + $date,
            'expires_at' => $date,
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['pending', 'approved', 'rejected']),
                'readonly' => true,
                'list' => true,
            ],
            'description' => ['type' => 'textarea', 'max' => 2000, 'wide' => true],
        ];
    }

    protected function compare(array $input): array
    {
        return $input['issued_at'] !== '' && $input['expires_at'] !== '' && $input['expires_at'] < $input['issued_at']
            ? ['expires_at' => lang('Common.check_field', [$this->text('expires_at')])]
            : [];
    }

    /** What was approved is what was there: a change has to be seen again. */
    protected function row(array $row, array $input, ?int $id): array
    {
        $old = $id === null ? null : model(DocumentModel::class, false)->find($id);
        $changed = !$old;
        foreach (['type', 'number', 'issuer', 'issued_at', 'expires_at'] as $name) {
            $changed = $changed || (string) $old[$name] !== (string) $row[$name];
        }

        return $row + ($changed ? ['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null, 'notice' => null] : []);
    }

    protected function more(array $row): string
    {
        $url = site_url('evidence/documents/' . $row['id']);
        $actions = [];
        if ($row['file_uuid']) {
            $actions[] = [site_url('files/' . $row['file_uuid']), $row['file_name'], 'outline-secondary', 'bi-download', 'link'];
        }
        if (auth_can('evidence.approvals.update') && $row['file_uuid']) {
            if ($row['status'] !== 'approved') {
                $actions[] = [$url . '/approve', $this->text('approve'), 'success', 'bi-check-lg'];
            }
            if ($row['status'] !== 'rejected') {
                $actions[] = [$url . '/reject', $this->text('reject'), 'outline-danger', 'bi-x-lg'];
            }
        }

        return view('Modules\Evidence\Views\document', [
            'url' => $url,
            'document' => $row,
            'actions' => $actions,
            'can' => auth_can('evidence.documents.update'),
        ], ['saveData' => false]);
    }

    public function file(int $id)
    {
        $page = 'evidence/documents/' . $id;
        $document = model(DocumentModel::class, false)->find($id);
        if (!$document) {
            return $this->refuse('evidence/documents', lang('Catalog.not_found'));
        }
        try {
            $file = service('files')->upload($this->request->getFile('file'), 'evidence_documents', $id, 'evidence.documents.view');
        } catch (FileException $error) {
            return $this->refuse($page, $error->getMessage());
        }
        // The previous file stays in the storage: published passports may point to it.
        model(DocumentModel::class, false)->update($id, [
            'file_uuid' => $file['uuid'],
            'file_name' => $file['name'],
            'status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);

        return $this->done($page, lang('Catalog.saved'));
    }

    public function review(int $id, string $decision)
    {
        $page = 'evidence/documents/' . $id;
        $document = model(DocumentModel::class, false)->find($id);
        if (!$document || !$document['file_uuid']) {
            return $this->refuse($page, $this->text('needs_file'));
        }
        model(DocumentModel::class, false)->update($id, [
            'status' => $decision === 'approve' ? 'approved' : 'rejected',
            'reviewed_by' => auth_user()['id'] ?? null,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->done($page, lang('Catalog.saved'));
    }

    public function delete(int $id)
    {
        $answer = parent::delete($id);
        if (!model(DocumentModel::class, false)->find($id)) {
            foreach (model(FilesModel::class)->attachedTo('evidence_documents', $id) as $file) {
                service('files')->delete((int) $file['id']);
            }
        }

        return $answer;
    }
}
