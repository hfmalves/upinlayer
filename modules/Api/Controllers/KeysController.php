<?php

namespace Modules\Api\Controllers;

use Modules\Api\Models\KeyModel;
use Modules\Api\Services\Keys;
use Modules\Catalog\Controllers\RecordsController;
use Modules\Channels\Models\ChannelModel;

class KeysController extends RecordsController
{
    protected const MODULE = 'api';
    protected const AREA = 'keys';
    protected const MODEL = KeyModel::class;
    private const SHOWN = 'api_new_key';

    private ?string $new = null;

    protected function fields(): array
    {
        return [
            'name' => ['max' => 150, 'required' => true, 'unique' => true, 'list' => true, 'help' => 'name_example'],
            'prefix' => ['readonly' => true, 'list' => true],
            'access' => ['type' => 'select', 'options' => $this->labels('access', ['read', 'write']), 'required' => true, 'default' => 'read', 'list' => true],
            'costs' => ['type' => 'select', 'options' => ['0' => lang('Catalog.no'), '1' => lang('Catalog.yes')], 'required' => true, 'default' => '0', 'note' => 'costs_help'],
            'channel_id' => ['type' => 'select', 'model' => ChannelModel::class, 'options' => $this->choices(ChannelModel::class, 'name'), 'note' => 'channel_help'],
            'expires_at' => ['type' => 'date', 'rules' => ['valid_date[Y-m-d]'], 'note' => 'expires_help', 'list' => true],
            'status' => ['type' => 'select', 'options' => $this->labels('status', ['active', 'revoked']), 'required' => true, 'default' => 'active', 'list' => true],
            'last_used_at' => ['readonly' => true, 'list' => true],
        ];
    }

    public function index()
    {
        // Shown once, to whoever created it.
        $key = session(self::SHOWN);
        session()->remove(self::SHOWN);

        return $this->listing($this->path(), [
            'title' => $this->text(static::AREA),
            'notice' => is_string($key) ? view('Modules\Api\Views\new_key', ['key' => $key], ['saveData' => false]) : '',
        ]);
    }

    public function store()
    {
        $answer = parent::store();
        if ($this->new !== null) {
            session()->setTempdata(self::SHOWN, $this->new, 5 * MINUTE);
        }

        return $answer;
    }

    public function write(array $data, ?int $id = null, array $parent = []): array
    {
        $result = parent::write($data, $id, $parent);
        $this->new = $result['errors'] === [] ? $this->new : null;

        return $result;
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        if ($id !== null) {
            return $row;
        }
        ['key' => $this->new, 'prefix' => $prefix, 'hash' => $hash] = Keys::make();

        return ['prefix' => $prefix, 'hash' => $hash] + $row;
    }

    /** The hash is of no use to anyone. */
    public function rows(array $rows): array
    {
        return array_map(static fn (array $row): array => array_diff_key($row, ['hash' => 1]), $rows);
    }
}
