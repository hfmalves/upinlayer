<?php

namespace Modules\Catalog\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Models\TenantModel;
use App\Services\Plans\PlanLimits;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\IncomingRequest;
use Config\App;
use Modules\Catalog\Rules;
use Modules\Catalog\Services\Translations;

/**
 * List with modals to create, edit and delete. Each area only describes its fields.
 * The forms are sent in the background by background-forms.js.
 *
 * Options of a field: rules (besides the size), max, required, list (column of the table), type (text, date, textarea,
 * select or checks, whose value is a list of ids like "1,2"), options (value => label), default, model (the value is the
 * id of one of its records), check (function that receives the value), unique, upper, decimal (accepts a comma), wide,
 * title (text of the label), help, note, separate (kept in another table by saveSeparate), groups (the field only
 * exists in these groups of attributes), when (only shown for some values of another field), readonly (only in lists) and translate (it has one more
 * field for each of the other languages of the company, such as name_es).
 *
 * Other modules can extend it: MODULE gives the permissions and the language file, which only needs its own texts.
 */
abstract class RecordsController extends BaseController
{
    use AnswersForms;

    protected const PER_PAGE = 20;

    protected const MODULE = 'catalog';

    /** Area of the permissions, name of the texts and address: {MODULE}/{AREA}. */
    protected const AREA = '';

    /** @var class-string<TenantModel> */
    protected const MODEL = '';

    /** Field that names a record in the lists and when deleting. */
    protected const LABEL = 'name';

    /** @var list<array{0: class-string<TenantModel>, 1: string}> Records that prevent the removal. */
    protected const USED_BY = [];

    /** @var list<class-string<PartsController>> What is managed in the page of each record. */
    protected const PARTS = [];

    /** The form of an area for other code, in the language in use. It also works in the jobs, which have no web request. */
    public static function make(): static
    {
        $request = service('request');
        $request = $request instanceof IncomingRequest ? $request : service('incomingrequest', config(App::class), false);
        $language = service('language');
        $locale = $language->getLocale();
        $asked = $request->getLocale();
        $form = new static();
        $form->initController($request, service('response'), service('logger'));
        // initController() goes back to the language of the session.
        $request->setLocale($asked);
        $language->setLocale($locale);

        return $form;
    }

    /** @return array<string, array<string, mixed>> */
    abstract protected function fields(): array;

    public function index()
    {
        return $this->listing($this->path(), ['title' => $this->text(static::AREA)]);
    }

    /**
     * @param string             $path  Address of the list
     * @param array              $page  Title and, inside another record, its parent
     * @param array<string, int> $owner Column and id of the record that owns the list
     */
    protected function listing(string $path, array $page, array $owner = []): string
    {
        $search = $this->request->getGet('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $records = model(static::MODEL, false)->where($owner);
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
        $this->sort($records);
        $rows = $records->orderBy('id')->paginate(static::PER_PAGE);

        return view('Modules\Catalog\Views\records', $page + [
            'parent' => null,
            'search' => $search,
            'table' => ['url' => site_url($path), 'pager' => $records->pager] + $this->table($rows),
        ]);
    }

    protected function sort(TenantModel $records): void
    {
        $records->orderBy(static::LABEL);
    }

    protected function path(): string
    {
        return static::MODULE . '/' . static::AREA;
    }

    /** Text of the module or, when it has none, the one shared by all. */
    protected function text(string $key, array $values = []): string
    {
        $own = ucfirst(static::MODULE) . '.' . $key;
        $text = lang($own, $values);

        return $text === $own ? lang('Catalog.' . $key, $values) : $text;
    }

    private ?array $languages = null;

    /** The fields and, after them, the ones of the translations. */
    private function everything(): array
    {
        $fields = $this->fields();
        if (!isset(Translations::TYPES[static::MODEL]) || array_filter(array_column($fields, 'translate')) === []) {
            return $fields;
        }
        $this->languages ??= array_slice(Translations::languages(), 1);
        $translated = array_filter($fields, static fn (array $field): bool => !empty($field['translate']));
        foreach ($this->languages as $locale) {
            foreach ($translated as $name => $field) {
                $fields["{$name}_{$locale}"] = [
                    'title' => ($field['title'] ?? $this->text($name)) . ' (' . lang('auth.languages.' . $locale) . ')',
                    'separate' => true,
                    'translation' => [$name, $locale],
                ] + array_intersect_key($field, ['type' => 1, 'max' => 1, 'wide' => 1, 'groups' => 1]);
            }
        }

        return $fields;
    }

    /** Records with everything that belongs to them, including the translations. */
    public function full(array $rows): array
    {
        $rows = $this->rows($rows);
        $names = array_filter(array_column($this->everything(), 'translation'));
        if ($rows === [] || $names === []) {
            return $rows;
        }
        $empty = array_fill_keys(array_map(static fn (array $name): string => implode('_', $name), $names), null);
        $texts = Translations::load(Translations::TYPES[static::MODEL], array_column($rows, 'id'));

        return array_map(static fn (array $row): array => $row + ($texts[(int) $row['id']] ?? []) + $empty, $rows);
    }

    private function saveTranslations(int $id, array $input): void
    {
        $values = [];
        foreach ($this->everything() as $name => $field) {
            if (isset($field['translation'])) {
                $values[$name] = [...$field['translation'], $input[$name]];
            }
        }
        if ($values !== []) {
            Translations::save(Translations::TYPES[static::MODEL], $id, $values);
        }
    }

    /** The fields with their texts. */
    public function describe(): array
    {
        $fields = $this->everything();
        foreach ($fields as $name => $field) {
            $fields[$name]['title'] = $field['title'] ?? $this->text($name);
            foreach (['help', 'note'] as $key) {
                if (isset($field[$key])) {
                    $fields[$name][$key] = $this->text($field[$key]);
                }
            }
        }

        return $fields;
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
            'parent' => [site_url($this->path()), $this->text(static::AREA)],
            'record' => $this->table([$row])['rows'][0],
            'fields' => $this->describe(),
            'more' => $this->more($row),
            'sections' => $sections,
        ]);
    }

    /** More content for the page of a record, in HTML. */
    protected function more(array $row): string
    {
        return '';
    }

    /** @return list<class-string<PartsController>> */
    protected function parts(array $row): array
    {
        $parts = static::PARTS;
        foreach (service('modules')->all() as $module) {
            if (service('modules')->isEnabled($module->key())) {
                array_push($parts, ...$module->recordParts()[static::MODULE . '.' . static::AREA] ?? []);
            }
        }

        return $parts;
    }

    public function store()
    {
        return $this->save($this->path());
    }

    public function update(int $id)
    {
        return $this->save($this->path(), $id);
    }

    public function delete(int $id)
    {
        return $this->remove($this->path(), $id);
    }

    /** What the table and its modals need. */
    protected function table(array $rows): array
    {
        $area = static::MODULE . '.' . static::AREA;

        return [
            'name' => static::MODULE . '-' . str_replace('_', '-', static::AREA),
            'heading' => $this->text(static::AREA),
            'url' => site_url($this->path()),
            'fields' => $this->describe(),
            'rows' => $this->full($rows),
            'label' => static::LABEL,
            'open' => static::PARTS ? site_url($this->path()) : null,
            'can' => [
                'create' => auth_can("{$area}.create"),
                'edit' => auth_can("{$area}.update"),
                'delete' => auth_can("{$area}.delete"),
            ],
        ];
    }

    /** @param array<string, int> $parent Column and id of the record that owns this one, already checked. */
    protected function save(string $page, ?int $id = null, array $parent = [])
    {
        // The model only finds records of the current company.
        if ($id !== null && !model(static::MODEL, false)->where($parent)->find($id)) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        $input = $this->request->getPost();
        $result = $this->write(is_array($input) ? $input : [], $id, $parent);

        return $result['errors'] === []
            ? $this->done($page, lang('Catalog.saved'))
            : $this->refuse($page, implode(' ', $result['errors']), $result['input'], array_diff_key($result['errors'], ['' => 1]));
    }

    /**
     * Checks and saves one record, whether it comes from a form or from an import. The id and the parent must already
     * belong to the company.
     *
     * @return array{id: int|null, input: array<string, string>, errors: array<string, string>}
     */
    public function write(array $data, ?int $id = null, array $parent = []): array
    {
        $this->receive($data);
        $input = $this->input($data);
        $errors = $this->errors($input) ?: $this->repeated($input, $id, $parent);
        if ($errors !== []) {
            return ['id' => $id, 'input' => $input, 'errors' => $errors];
        }
        // Forms, imports and the API all pass here.
        $refused = $id === null ? PlanLimits::refuses(static::MODEL) : null;
        if ($refused !== null) {
            return ['id' => null, 'input' => $input, 'errors' => ['' => $refused]];
        }
        $separate = array_filter($this->everything(), static fn (array $field): bool => !empty($field['separate']));
        $row = array_diff_key($input, $separate);
        $row = array_map(static fn (string $value): ?string => $value === '' ? null : $value, $row) + $parent;
        $row = $this->row($row, $input, $id);
        $records = model(static::MODEL, false);
        $db = db_connect();
        $db->transException(true)->transStart();
        try {
            $saved = $id === null ? $records->insert($row) : $records->update($id, $row);
            if ($saved) {
                $id ??= (int) $saved;
                $this->saveSeparate($id, $input);
                $this->saveTranslations($id, $input);
            }
            $db->transComplete();
        } catch (DatabaseException $error) {
            $db->transRollback();
            // Two people saving at the same time: the database has the last word on what cannot repeat.
            log_message('error', '[' . static::MODULE . '] ' . $error->getMessage());
            $saved = false;
        }

        return ['id' => $id, 'input' => $input, 'errors' => $saved ? [] : ['' => lang('Catalog.save_error')]];
    }

    /** What write() needs to save a record again without changing it. */
    public function dataOf(array $row): array
    {
        $row = $this->full([$row])[0];
        $data = [];
        foreach ($this->everything() as $name => $field) {
            $value = (string) ($row[$name] ?? '');
            $data[$name] = ($field['type'] ?? '') === 'checks' ? array_filter(explode(',', $value)) : $value;
        }

        return $data;
    }

    /** Records already read, with what is kept in other tables. */
    public function rows(array $rows): array
    {
        return $rows;
    }

    /** Before reading the fields, when they depend on what was sent. */
    protected function receive(array $data): void
    {
    }

    /** Last change to the columns, already checked. */
    protected function row(array $row, array $input, ?int $id): array
    {
        return $row;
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

        try {
            $deleted = $records->delete($id);
        } catch (DatabaseException $error) {
            // Other modules can point to this record too, and the database protects them.
            log_message('notice', '[' . static::MODULE . '] ' . $error->getMessage());

            return $this->refuse($page, lang('Catalog.in_use'));
        }

        if ($deleted && isset(Translations::TYPES[static::MODEL])) {
            Translations::remove(Translations::TYPES[static::MODEL], $id);
        }

        return $deleted
            ? $this->done($page, lang('Catalog.deleted'))
            : $this->refuse($page, lang('Catalog.save_error'));
    }

    /** @return array<string, string> Names of the records that a field can point to. */
    protected function choices(string $model, string $label): array
    {
        $rows = model($model, false)->select("id, {$label}")->orderBy($label)->findAll();
        if ($label === 'name' && isset(Translations::TYPES[$model])) {
            $rows = Translations::show($rows, $model);
        }

        return array_column($rows, $label, 'id');
    }

    /** @return array<string, string> */
    protected function labels(string $prefix, array $values): array
    {
        return array_combine($values, array_map(fn (string $value): string => $this->text("{$prefix}_{$value}"), $values));
    }

    /** Rules between fields, after each one is valid. @return array<string, string> */
    protected function compare(array $input): array
    {
        return [];
    }

    private function writable(): array
    {
        return array_filter($this->describe(), static fn (array $field): bool => empty($field['readonly']));
    }

    /** @return array<string, string> Only the known fields, always as text. */
    private function input(array $data): array
    {
        $input = [];
        foreach ($this->writable() as $name => $field) {
            $value = $data[$name] ?? '';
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
        $fields = $this->writable();
        foreach ($fields as $name => $field) {
            $rules[$name] = [empty($field['required']) ? 'permit_empty' : 'required', ...$field['rules'] ?? []];
            if (isset($field['max'])) {
                $rules[$name][] = "max_length[{$field['max']}]";
            }
        }
        $wrong = $this->validateData($input, $rules) ? [] : $this->validator->getErrors();
        $errors = [];
        foreach ($fields as $name => $field) {
            $title = $field['title'];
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
                $errors[$name] = lang('Catalog.repeated', [$this->text($name)]);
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
