<?php

namespace Modules\Catalog\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Models\TenantModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Rules;

/**
 * List with modals to create, edit and delete. Each area only describes its fields.
 * The forms are sent in the background by background-forms.js.
 *
 * Options of a field: rules (besides the size), max, required, list (column of the table), type (text, date, textarea,
 * select or checks, whose value is a list of ids like "1,2"), options (value => label), default, model (the value is the
 * id of one of its records), check (function that receives the value), unique, upper, decimal (accepts a comma), wide,
 * title (text of the label), help, note, separate (kept in another table by saveSeparate) and groups (the field only
 * exists in these groups of attributes).
 */
abstract class RecordsController extends BaseController
{
    use AnswersForms;

    protected const PER_PAGE = 20;

    /** Area of the permissions, name of the texts and address: catalog/{AREA}. */
    protected const AREA = '';

    /** @var class-string<TenantModel> */
    protected const MODEL = '';

    /** Field that names a record in the lists and when deleting. */
    protected const LABEL = 'name';

    /** @var list<array{0: class-string<TenantModel>, 1: string}> Records that prevent the removal. */
    protected const USED_BY = [];

    /** @var list<class-string<PartsController>> What is managed in the page of each record. */
    protected const PARTS = [];

    /** @return array<string, array<string, mixed>> */
    abstract protected function fields(): array;

    public function index()
    {
        $search = $this->request->getGet('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $records = model(static::MODEL, false);
        if ($search !== '') {
            // like() does not escape % and _ by itself.
            $text = db_connect()->escapeLikeString($search);
            $records->groupStart();
            foreach ($this->fields() as $name => $field) {
                if (($field['type'] ?? 'text') === 'text' && empty($field['separate'])) {
                    $records->orLike($name, $text);
                }
            }
            $records->groupEnd();
        }
        $rows = $records->orderBy(static::LABEL)->orderBy('id')->paginate(static::PER_PAGE);

        return view('Modules\Catalog\Views\records', [
            'title' => lang('Catalog.' . static::AREA),
            'search' => $search,
            'table' => $this->table($rows) + ['pager' => $records->pager],
        ]);
    }

    /** One record with everything that belongs to it. */
    public function show(int $id)
    {
        $row = model(static::MODEL, false)->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $sections = [];
        foreach ($this->parts($row) as $class) {
            $controller = new $class();
            $controller->initController($this->request, $this->response, $this->logger);
            $sections[] = $controller->section($row);
        }

        return view('Modules\Catalog\Views\record', [
            'title' => $row[static::LABEL],
            'parent' => [site_url('catalog/' . static::AREA), lang('Catalog.' . static::AREA)],
            'record' => $this->table([$row])['rows'][0],
            'fields' => $this->fields(),
            'sections' => $sections,
        ]);
    }

    /** @return list<class-string<PartsController>> */
    protected function parts(array $row): array
    {
        return static::PARTS;
    }

    public function store()
    {
        return $this->save('catalog/' . static::AREA);
    }

    public function update(int $id)
    {
        return $this->save('catalog/' . static::AREA, $id);
    }

    public function delete(int $id)
    {
        return $this->remove('catalog/' . static::AREA, $id);
    }

    /** What the table and its modals need. */
    protected function table(array $rows): array
    {
        $area = static::AREA;

        return [
            'name' => $area,
            'url' => site_url('catalog/' . $area),
            'fields' => $this->fields(),
            'rows' => $rows,
            'label' => static::LABEL,
            'open' => static::PARTS ? site_url('catalog/' . $area) : null,
            'can' => [
                'create' => auth_can("catalog.{$area}.create"),
                'edit' => auth_can("catalog.{$area}.update"),
                'delete' => auth_can("catalog.{$area}.delete"),
            ],
        ];
    }

    /** @param array<string, int> $parent Column and id of the record that owns this one, already checked. */
    protected function save(string $page, ?int $id = null, array $parent = [])
    {
        $records = model(static::MODEL, false);
        // The model only finds records of the current company.
        if ($id !== null && !$records->where($parent)->find($id)) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        $input = $this->input();
        $errors = $this->errors($input);
        if ($errors === []) {
            $errors = $this->repeated($input, $id, $parent);
        }
        if ($errors !== []) {
            return $this->refuse($page, implode(' ', $errors), $input, $errors);
        }
        $separate = array_filter($this->fields(), static fn (array $field): bool => !empty($field['separate']));
        $row = array_diff_key($input, $separate);
        $row = array_map(static fn (string $value): ?string => $value === '' ? null : $value, $row) + $parent;
        $db = db_connect();
        $db->transException(true)->transStart();
        try {
            $saved = $id === null ? $records->insert($row) : $records->update($id, $row);
            if ($saved) {
                $this->saveSeparate($id ?? (int) $saved, $input);
            }
            $db->transComplete();
        } catch (DatabaseException $error) {
            $db->transRollback();
            // Two people saving at the same time: the database has the last word on what cannot repeat.
            log_message('error', '[Catalog] ' . $error->getMessage());
            $saved = false;
        }

        return $saved
            ? $this->done($page, lang('Catalog.saved'))
            : $this->refuse($page, lang('Catalog.save_error'), $input);
    }

    /** Saves the separate fields, in the same transaction (see HasAttributes and HasGroups). */
    protected function saveSeparate(int $id, array $input): void
    {
    }

    /** @param array<string, int> $parent */
    protected function remove(string $page, int $id, array $parent = [])
    {
        $records = model(static::MODEL, false);
        if (!$records->where($parent)->find($id)) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        foreach (static::USED_BY as [$model, $column]) {
            if (model($model, false)->where($column, $id)->countAllResults() > 0) {
                return $this->refuse($page, lang('Catalog.in_use'));
            }
        }

        return $records->delete($id)
            ? $this->done($page, lang('Catalog.deleted'))
            : $this->refuse($page, lang('Catalog.save_error'));
    }

    /** @return array<string, string> Names of the records that a field can point to. */
    protected function choices(string $model, string $label): array
    {
        return array_column(model($model, false)->select("id, {$label}")->orderBy($label)->findAll(), $label, 'id');
    }

    /** @return array<string, string> */
    protected function labels(string $prefix, array $values): array
    {
        return array_combine($values, array_map(static fn (string $value): string => lang("Catalog.{$prefix}_{$value}"), $values));
    }

    /** Rules between fields, after each one is valid. @return array<string, string> */
    protected function compare(array $input): array
    {
        return [];
    }

    /** @return array<string, string> Only the known fields, always as text. */
    private function input(): array
    {
        $input = [];
        foreach ($this->fields() as $name => $field) {
            $value = $this->request->getPost($name);
            if (($field['type'] ?? '') === 'checks') {
                $value = is_array($value) ? implode(',', array_unique(array_filter($value, is_string(...)))) : '';
            }
            $value = is_string($value) ? trim($value) : '';
            $value = !empty($field['upper']) ? strtoupper($value) : $value;
            $input[$name] = !empty($field['decimal']) ? str_replace(',', '.', $value) : $value;
        }

        return $input;
    }

    /** @return array<string, string> */
    private function errors(array $input): array
    {
        $rules = [];
        foreach ($this->fields() as $name => $field) {
            $rules[$name] = [empty($field['required']) ? 'permit_empty' : 'required', ...$field['rules'] ?? []];
            if (isset($field['max'])) {
                $rules[$name][] = "max_length[{$field['max']}]";
            }
        }
        $wrong = $this->validateData($input, $rules) ? [] : $this->validator->getErrors();
        $errors = [];
        foreach ($this->fields() as $name => $field) {
            $title = $field['title'] ?? lang("Catalog.{$name}");
            if (isset($wrong[$name])) {
                $errors[$name] = lang('Common.check_field', [$title]);
            }
            $value = $input[$name];
            if ($value === '' || isset($errors[$name])) {
                continue;
            }
            $valid = !isset($field['check']) || $field['check']($value);
            if (isset($field['model'])) {
                $valid = ctype_digit($value) && model($field['model'], false)->find((int) $value) !== null;
            } elseif (isset($field['options'])) {
                $values = ($field['type'] ?? '') === 'checks' ? explode(',', $value) : [$value];
                $valid = array_diff($values, array_map(strval(...), array_keys($field['options']))) === [];
            }
            if (!$valid) {
                $errors[$name] = lang('Common.check_field', [$title]);
            }
        }

        return $errors ?: $this->compare($input);
    }

    /** @return array<string, string> */
    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $errors = [];
        foreach ($this->fields() as $name => $field) {
            if (empty($field['unique']) || $input[$name] === '') {
                continue;
            }
            $records = model(static::MODEL, false)->where($name, $input[$name]);
            if ($id !== null) {
                $records->where('id !=', $id);
            }
            if ($records->countAllResults() > 0) {
                $errors[$name] = lang('Catalog.repeated', [lang("Catalog.{$name}")]);
            }
        }

        return $errors;
    }

    /** Fields that identify a company or a person in the supply chain. */
    protected function identity(): array
    {
        return [
            'tax_id' => ['max' => 50, 'list' => true],
            'country_code' => [
                'type' => 'select',
                'options' => Rules::countries(),
                'required' => true,
                'list' => true,
            ],
            'gln' => ['max' => 13, 'check' => Rules::gln(...)],
            'eori' => ['max' => 17, 'upper' => true, 'rules' => ['regex_match[/\A[A-Z]{2}[A-Z0-9]{1,15}\z/]']],
        ];
    }
}
