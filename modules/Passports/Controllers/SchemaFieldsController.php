<?php

namespace Modules\Passports\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Passports\Models\SchemaFieldModel;
use Modules\Passports\Models\SchemaModel;
use Modules\Passports\Services\ProductData;

class SchemaFieldsController extends PartsController
{
    protected const MODULE = 'passports';
    protected const AREA = 'schema_fields';
    protected const PATH = 'fields';
    protected const PARENT_AREA = 'schemas';
    protected const PARENT_COLUMN = 'schema_id';
    protected const PARENT_MODEL = SchemaModel::class;
    protected const MODEL = SchemaFieldModel::class;
    protected const LABEL = 'field';

    private ?array $titles = null;
    private bool $locked = false;

    protected function prepare(array $owner): void
    {
        $this->locked = $owner['status'] !== 'draft';
    }

    protected function table(array $rows): array
    {
        return ($this->locked ? ['can' => ['create' => false, 'edit' => false, 'delete' => false]] : []) + parent::table($rows);
    }

    protected function fields(): array
    {
        return [
            'field' => ['type' => 'select', 'options' => $this->titles ??= (new ProductData())->titles(), 'required' => true, 'list' => true],
            'level' => [
                'type' => 'select',
                'options' => $this->labels('level', ['blocking', 'warning', 'recommendation']),
                'required' => true,
                'default' => 'blocking',
                'list' => true,
            ],
            'needs_evidence' => [
                'type' => 'select',
                'options' => ['0' => lang('Catalog.no'), '1' => lang('Catalog.yes')],
                'required' => true,
                'default' => '0',
                'list' => true,
            ],
            'access' => [
                'type' => 'select',
                'options' => $this->labels('access', ['public', 'restricted']),
                'required' => true,
                'default' => 'public',
                'list' => true,
                'note' => 'access_help',
            ],
            'position' => ['max' => 4, 'required' => true, 'rules' => ['is_natural'], 'default' => '0', 'list' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        if ($this->locked) {
            return ['field' => $this->text('schema_locked')];
        }
        $records = model(SchemaFieldModel::class, false)->where(['field' => $input['field']] + $parent);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0 ? ['field' => lang('Catalog.repeated', [$this->text('field')])] : [];
    }

    protected function remove(string $page, int $id, array $parent = [])
    {
        return $this->locked ? $this->refuse($page, $this->text('schema_locked')) : parent::remove($page, $id, $parent);
    }
}
