<?php

namespace Modules\Evidence\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Evidence\Models\DocumentModel;
use Modules\Evidence\Models\LinkModel;
use Modules\Evidence\Services\Targets;

/** What a document proves: a whole record, or one field of a product. */
class LinksController extends PartsController
{
    protected const MODULE = 'evidence';
    protected const AREA = 'links';
    protected const PATH = 'links';
    protected const PARENT_AREA = 'documents';
    protected const PARENT_COLUMN = 'document_id';
    protected const PARENT_MODEL = DocumentModel::class;
    protected const MODEL = LinkModel::class;
    protected const LABEL = 'target_id';

    private ?array $targets = null;
    private ?array $names = null;

    protected function fields(): array
    {
        return [
            'target' => [
                'type' => 'select',
                'options' => $this->targets ??= Targets::options(),
                'required' => true,
                'separate' => true,
                'list' => true,
            ],
            'field' => [
                'type' => 'select',
                'options' => $this->names ??= Targets::fields(),
                'list' => true,
                'note' => 'field_help',
            ],
        ];
    }

    public function rows(array $rows): array
    {
        return array_map(static fn (array $row): array => $row + ['target' => Targets::key($row['target_type'], $row['target_id'])], $rows);
    }

    protected function table(array $rows): array
    {
        return ['label' => 'target'] + parent::table($rows);
    }

    protected function compare(array $input): array
    {
        return $input['field'] !== '' && $input['target'][0] !== 'p' ? ['field' => $this->text('field_only_product')] : [];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $records = model(LinkModel::class, false)
            ->where(Targets::columns($input['target']) + ['field' => $input['field'] === '' ? null : $input['field']] + $parent);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0 ? ['target' => lang('Catalog.repeated', [$this->text('target')])] : [];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        return Targets::columns($input['target']) + $row;
    }
}
