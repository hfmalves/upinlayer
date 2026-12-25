<?php

namespace Modules\Channels\Controllers;

use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Services\Translations;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\NameModel;
use Modules\Channels\Models\ProductCodeModel;
use Modules\Channels\Models\RunModel;
use Modules\Channels\Models\VariantCodeModel;
use Modules\Channels\Services\DatabaseConnector;
use Modules\Channels\Services\DatabaseSource;
use Modules\Channels\Services\Erps;
use Modules\Channels\Services\Feed;
use Modules\Channels\Services\Schedule;

class ChannelsController extends RecordsController
{
    protected const MODULE = 'channels';
    protected const AREA = 'channels';
    protected const MODEL = ChannelModel::class;
    protected const PARTS = [FieldsController::class];

    private const API = ['connection', ['api_json', 'api_xml']];
    private const DATABASE = ['connection', ['mssql']];
    private const PATHS = ['connection', ['file', 'api_json', 'api_xml']];

    protected function path(): string
    {
        return 'channels';
    }

    protected function fields(): array
    {
        $url = ['max' => 1024, 'rules' => ['valid_url_strict[https]'], 'wide' => true, 'when' => self::API];

        $languages = Translations::languages();

        return [
            'name' => ['max' => 150, 'required' => true, 'unique' => true, 'list' => true],
            'direction' => [
                'type' => 'select',
                'options' => $this->labels('direction', ['both', 'import', 'export']),
                'required' => true,
                'default' => 'both',
                'list' => true,
            ],
            'connection' => [
                'type' => 'select',
                'options' => $this->labels('connection', ['file', 'sheet', 'api_json', 'api_xml', 'mssql']),
                'required' => true,
                'default' => 'file',
                'list' => true,
            ],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['active', 'archived']),
                'required' => true,
                'default' => 'active',
                'list' => true,
            ],
            'locale' => [
                'type' => 'select',
                'options' => array_combine($languages, array_map(static fn (string $code): string => lang('auth.languages.' . $code), $languages)),
                'list' => true,
                'note' => 'locale_help',
            ],
            'item_path' => ['max' => 255, 'rules' => [Feed::PATH], 'default' => 'products/product', 'note' => 'item_path_help', 'when' => self::PATHS],
            'variant_path' => ['max' => 255, 'rules' => [Feed::PATH], 'note' => 'variant_path_help', 'when' => self::PATHS],
            'import_url' => $url,
            'export_url' => $url,
            'auth' => [
                'type' => 'select',
                'options' => $this->labels('auth', ['none', 'bearer', 'basic', 'header']),
                'required' => true,
                'default' => 'none',
                'when' => self::API,
            ],
            'auth_name' => [
                'max' => 100,
                'rules' => ['regex_match[/\A[A-Za-z0-9\-_]+\z/]'],
                'help' => 'auth_name_help',
                'when' => ['auth', ['header']],
            ],
            'secret' => [
                'type' => 'password',
                'max' => 2000,
                // It goes in a header of the request.
                'rules' => ['regex_match[/\A[\x20-\x7E]+\z/]'],
                'note' => 'secret_help',
                'when' => ['auth', ['bearer', 'basic', 'header']],
            ],
            'erp' => ['type' => 'select', 'options' => Erps::names(), 'note' => 'erp_help', 'when' => self::DATABASE],
            'db_host' => ['max' => 190, 'check' => static fn (string $host): bool => preg_match(DatabaseConnector::HOST, $host) === 1, 'note' => 'db_host_help', 'when' => self::DATABASE],
            'db_name' => ['max' => 128, 'rules' => ['regex_match[/\A[^;{}"\x27=\x00-\x1F]+\z/u]'], 'when' => self::DATABASE],
            'db_view' => ['max' => 257, 'check' => static fn (string $view): bool => preg_match(DatabaseSource::VIEW, $view) === 1, 'note' => 'db_view_help', 'when' => self::DATABASE],
            'db_user' => ['max' => 128, 'rules' => ['regex_match[/\A[^;{}"\x27=\x00-\x1F]+\z/u]'], 'note' => 'db_user_help', 'when' => self::DATABASE],
            'db_password' => ['type' => 'password', 'max' => 128, 'note' => 'db_password_help', 'when' => self::DATABASE],
            'schedule' => [
                'type' => 'select',
                'options' => array_combine(Schedule::EVERY, array_map(fn (string $every): string => $this->text("schedule_{$every}_option"), Schedule::EVERY)),
                'note' => 'schedule_help',
                'when' => ['connection', Schedule::CONNECTIONS],
            ],
            'schedule_day' => ['type' => 'select', 'options' => $this->labels('schedule_day', range(1, 7)), 'when' => ['schedule', ['week']]],
            'schedule_hour' => [
                'type' => 'select',
                'options' => array_map(static fn (int $hour): string => sprintf('%02d:00', $hour), range(0, 23)),
                'note' => 'schedule_hour_help',
                'when' => ['schedule', ['day', 'week']],
            ],
        ];
    }

    /** The key never leaves the server. */
    public function rows(array $rows): array
    {
        return array_map(static fn (array $row): array => ['secret' => '', 'db_password' => ''] + $row, $rows);
    }

    protected function compare(array $input): array
    {
        $errors = [];
        $missing = fn (string $name): string => lang('Common.check_field', [$this->text($name)]);
        if (in_array($input['connection'], ['file', 'api_xml'], true) && !str_contains($input['item_path'], '/')) {
            $errors['item_path'] = $this->text('two_levels');
        }
        if (in_array($input['connection'], ['file', 'sheet'], true)) {
            return $errors;
        }
        if ($input['schedule'] !== '') {
            if (session('auth.logged_in') && (!auth_can('catalog.products.create') || !auth_can('catalog.products.update'))) {
                $errors['schedule'] = $this->text('schedule_denied');
            } elseif (!Schedule::isAllowed()) {
                $errors['schedule'] = $this->text('schedule_plan');
            }
            foreach (['schedule_hour' => ['day', 'week'], 'schedule_day' => ['week']] as $name => $when) {
                if (in_array($input['schedule'], $when, true) && $input[$name] === '') {
                    $errors[$name] = $missing($name);
                }
            }
        }
        if ($input['connection'] === 'mssql') {
            foreach (['erp', 'db_host', 'db_name', 'db_user'] as $name) {
                if ($input[$name] === '') {
                    $errors[$name] = $missing($name);
                }
            }

            return $errors;
        }
        foreach (['import', 'export'] as $direction) {
            if (in_array($input['direction'], ['both', $direction], true) && $input["{$direction}_url"] === '') {
                $errors["{$direction}_url"] = $missing("{$direction}_url");
            }
        }
        if ($input['auth'] === 'header' && $input['auth_name'] === '') {
            $errors['auth_name'] = $missing('auth_name');
        }
        if ($input['auth'] === 'basic' && $input['secret'] !== '' && !str_contains($input['secret'], ':')) {
            $errors['secret'] = $missing('secret');
        }

        return $errors;
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $errors = parent::repeated($input, $id, $parent);
        if ($input['connection'] === 'mssql') {
            // An empty password keeps the saved one, but it is never sent to another server.
            $old = $id === null || $input['db_password'] !== '' ? null : model(ChannelModel::class, false)->find($id);
            if ($input['db_password'] === '' && (empty($old['db_password']) || strcasecmp((string) $old['db_host'], $input['db_host']) !== 0)) {
                $errors['db_password'] = $this->text('password_needed');
            }

            return $errors;
        }
        if ($input['auth'] === 'none' || in_array($input['connection'], ['file', 'sheet'], true) || $input['secret'] !== '') {
            return $errors;
        }
        // An empty key keeps the saved one, but only for the same servers: it cannot be sent somewhere else.
        $old = $id === null ? null : model(ChannelModel::class, false)->find($id);
        $hosts = static fn (array $row): array => array_unique(array_filter([
            parse_url((string) $row['import_url'], PHP_URL_HOST),
            parse_url((string) $row['export_url'], PHP_URL_HOST),
        ]));
        if (empty($old['secret']) || $old['auth'] !== $input['auth'] || array_diff($hosts($input), $hosts($old)) !== []) {
            $errors['secret'] = $this->text('secret_needed');
        }

        return $errors;
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        $automatic = in_array($input['connection'], Schedule::CONNECTIONS, true) && ($input['connection'] === 'mssql' || $input['direction'] !== 'export');
        $row = [
            'schedule' => $automatic ? $row['schedule'] : null,
            'schedule_hour' => $automatic && in_array($input['schedule'], ['day', 'week'], true) ? $row['schedule_hour'] : null,
            'schedule_day' => $automatic && $input['schedule'] === 'week' ? $row['schedule_day'] : null,
        ] + $row;
        $row['next_import_at'] = Schedule::next($row);
        $row['import_warned'] = 0;
        if ($input['connection'] === 'mssql') {
            // Data only comes in: nothing is ever written in the ERP.
            $row = [
                'direction' => 'import',
                'db_view' => $input['db_view'] ?: (Erps::view($input['erp']) ?: null),
                'db_password' => base64_encode(service('encrypter')->encrypt($input['db_password'])),
                'item_path' => null,
                'variant_path' => null,
                'import_url' => null,
                'export_url' => null,
                'auth' => 'none',
                'auth_name' => null,
                'secret' => null,
            ] + $row;

            return $input['db_password'] === '' ? array_diff_key($row, ['db_password' => 1]) : $row;
        }
        $row = array_fill_keys(['erp', 'db_host', 'db_name', 'db_view', 'db_user', 'db_password'], null) + $row;
        if ($input['connection'] === 'sheet') {
            // Each row is one item, so there is nothing to look for inside it.
            $row = ['item_path' => null, 'variant_path' => null] + $row;
        }
        if (in_array($input['connection'], ['file', 'sheet'], true) || $input['auth'] === 'none') {
            return ['auth' => 'none', 'auth_name' => null, 'secret' => null] + $row;
        }
        if ($input['secret'] === '') {
            unset($row['secret']);

            return $row;
        }

        return ['secret' => base64_encode(service('encrypter')->encrypt($input['secret']))] + $row;
    }

    protected function more(array $row): string
    {
        $count = static fn (string $model): int => model($model, false)->where('channel_id', $row['id'])->countAllResults();
        $manage = auth_can('channels.channels.update') && $row['status'] === 'active';

        return view('Modules\Channels\Views\channel', [
            'channel' => $row,
            'next' => $row['next_import_at'] !== null && $row['status'] === 'active' ? Schedule::local($row['next_import_at']) : null,
            'counts' => [
                'names' => $count(NameModel::class),
                'products' => $count(ProductCodeModel::class),
                'variants' => $count(VariantCodeModel::class),
            ],
            'pending' => model(NameModel::class, false)
                ->where(['channel_id' => $row['id'], 'option_id' => null, 'category_id' => null])
                ->countAllResults(),
            'runs' => model(RunModel::class, false)->where('channel_id', $row['id'])->orderBy('id', 'DESC')->findAll(10),
            'can' => [
                'database' => $manage && $row['connection'] === 'mssql',
                'import' => $manage && $row['direction'] !== 'export' && auth_can('catalog.products.create')
                    && auth_can('catalog.products.update'),
                'export' => $manage && $row['direction'] !== 'import' && auth_can('catalog.products.view'),
            ],
        ], ['saveData' => false]);
    }
}
