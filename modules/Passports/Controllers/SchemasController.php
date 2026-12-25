<?php

namespace Modules\Passports\Controllers;

use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Models\CategoryModel;
use Modules\Passports\Models\SchemaFieldModel;
use Modules\Passports\Models\SchemaModel;

/** A version in use never changes: a new one is prepared as a draft and takes its place. */
class SchemasController extends RecordsController
{
    protected const MODULE = 'passports';
    protected const AREA = 'schemas';
    protected const MODEL = SchemaModel::class;
    protected const PARTS = [SchemaFieldsController::class];

    protected function fields(): array
    {
        $categories = array_map(static fn (array $row): string => $row['path'], model(CategoryModel::class, false)->tree());

        return [
            'name' => ['max' => 150, 'required' => true, 'list' => true],
            'version' => ['readonly' => true, 'list' => true],
            'category_id' => [
                'type' => 'select',
                'model' => CategoryModel::class,
                'options' => $categories,
                'list' => true,
                'note' => 'schema_category_help',
            ],
            'valid_from' => ['type' => 'date', 'rules' => ['valid_date[Y-m-d]'], 'list' => true],
            'legal_source' => ['max' => 500, 'wide' => true, 'note' => 'legal_source_help'],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['draft', 'active', 'retired']),
                'readonly' => true,
                'list' => true,
            ],
            'description' => ['type' => 'textarea', 'max' => 2000, 'wide' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $old = $id === null ? null : model(SchemaModel::class, false)->find($id);
        if ($old && $old['status'] !== 'draft') {
            return ['name' => $this->text('schema_locked')];
        }
        $same = model(SchemaModel::class, false)->where('name', $input['name']);
        if ($old) {
            // The other versions keep the name.
            $same->where('name !=', $old['name']);
        }

        return $same->countAllResults() > 0 ? ['name' => lang('Catalog.repeated', [$this->text('name')])] : [];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        return $row + ($id === null ? ['version' => 1, 'status' => 'draft'] : []);
    }

    protected function more(array $row): string
    {
        $url = site_url('passports/schemas/' . $row['id']);
        $actions = [];
        if ($row['status'] === 'draft' && auth_can('passports.schemas.update')) {
            $actions[] = [$url . '/activate', $this->text('activate'), 'success', 'bi-check-lg'];
        }
        if ($row['status'] !== 'draft' && auth_can('passports.schemas.create')) {
            $actions[] = [$url . '/version', $this->text('new_version'), 'primary', 'bi-files'];
        }

        return view('Modules\Catalog\Views\actions', ['actions' => $actions], ['saveData' => false])
            . '<p class="small ah-muted">' . esc($this->text('schema_warning')) . '</p>';
    }

    public function activate(int $id)
    {
        $page = 'passports/schemas/' . $id;
        $schema = model(SchemaModel::class, false)->find($id);
        if (!$schema || $schema['status'] !== 'draft') {
            return $this->refuse($page, $this->text('schema_locked'));
        }
        if (model(SchemaFieldModel::class, false)->where('schema_id', $id)->countAllResults() === 0) {
            return $this->refuse($page, $this->text('schema_empty'));
        }
        $db = db_connect();
        $db->transStart();
        foreach (model(SchemaModel::class, false)->where(['name' => $schema['name'], 'status' => 'active'])->findAll() as $old) {
            model(SchemaModel::class, false)->update($old['id'], ['status' => 'retired']);
        }
        model(SchemaModel::class, false)->update($id, ['status' => 'active']);
        $db->transComplete();

        return $this->done($page, lang('Catalog.saved'));
    }

    /** Copies a version, with its fields, to a draft with the next number. */
    public function version(int $id)
    {
        $schema = model(SchemaModel::class, false)->find($id);
        if (!$schema) {
            return $this->refuse('passports/schemas', lang('Catalog.not_found'));
        }
        $draft = model(SchemaModel::class, false)->where(['name' => $schema['name'], 'status' => 'draft'])->first();
        if ($draft) {
            return $this->done('passports/schemas/' . $draft['id'], $this->text('draft_exists'), true);
        }
        $last = model(SchemaModel::class, false)->where('name', $schema['name'])->orderBy('version', 'DESC')->first();
        $db = db_connect();
        $db->transStart();
        $new = model(SchemaModel::class, false)->insert(
            ['version' => (int) $last['version'] + 1, 'status' => 'draft', 'valid_from' => null] + $this->copy($schema),
        );
        foreach (model(SchemaFieldModel::class, false)->where('schema_id', $id)->orderBy('id')->findAll() as $field) {
            model(SchemaFieldModel::class, false)->insert(['schema_id' => $new] + $this->copy($field));
        }
        $db->transComplete();

        return $this->done('passports/schemas/' . $new, lang('Catalog.saved'));
    }

    public function delete(int $id)
    {
        $schema = model(SchemaModel::class, false)->find($id);
        // Published passports say which version they followed.
        if ($schema && $schema['status'] !== 'draft') {
            return $this->refuse('passports/schemas', $this->text('schema_locked'));
        }

        return parent::delete($id);
    }

    private function copy(array $row): array
    {
        return array_diff_key($row, array_flip(['id', 'client_id', 'created_at', 'updated_at']));
    }
}
