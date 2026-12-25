<?php

namespace Modules\Channels\Controllers;

use Modules\Channels\Models\FieldModel;
use Modules\Channels\Services\Feed;

/** Where each field of the catalogue is in the file of the channel. */
class FieldsController extends ChannelPartsController
{
    protected const AREA = 'fields';
    protected const PATH = 'fields';
    protected const MODEL = FieldModel::class;
    protected const LABEL = 'field';

    private ?array $titles = null;

    protected function fields(): array
    {
        return [
            'field' => [
                'type' => 'select',
                'options' => $this->titles ??= $this->catalog()->titles(),
                'required' => true,
                'list' => true,
            ],
            'path' => ['max' => 255, 'required' => true, 'rules' => [Feed::VALUE_PATH], 'list' => true, 'note' => 'path_help'],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        return $this->exists(['field' => $input['field']] + $parent, $id)
            ? ['field' => lang('Catalog.repeated', [$this->text('field')])]
            : [];
    }
}
