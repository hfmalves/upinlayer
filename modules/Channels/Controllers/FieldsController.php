<?php

namespace Modules\Channels\Controllers;

use Modules\Channels\Models\FieldModel;
use Modules\Channels\Services\Feed;
use Modules\Channels\Services\Spreadsheet;

/** Where each field of the catalogue is in the file of the channel. */
class FieldsController extends ChannelPartsController
{
    protected const AREA = 'fields';
    protected const PATH = 'fields';
    protected const MODEL = FieldModel::class;
    protected const LABEL = 'field';

    private ?array $titles = null;
    private bool $sheet = false;

    protected function prepare(array $owner): void
    {
        $this->sheet = in_array($owner['connection'], ['sheet', 'mssql'], true);
    }

    protected function fields(): array
    {
        return [
            'field' => [
                'type' => 'select',
                'options' => $this->titles ??= $this->catalog()->titles(),
                'required' => true,
                'list' => true,
            ],
            'path' => [
                'max' => 255,
                'required' => true,
                // In a spreadsheet it is the title of the column, written as it is there.
                'rules' => $this->sheet ? [] : [Feed::VALUE_PATH],
                'list' => true,
                'note' => $this->sheet ? 'column_help' : 'path_help',
            ],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        return $this->exists(['field' => $input['field']] + $parent, $id)
            ? ['field' => lang('Catalog.repeated', [$this->text('field')])]
            : [];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        return ($this->sheet ? ['path' => Spreadsheet::name($input['path'])] : []) + $row;
    }
}
