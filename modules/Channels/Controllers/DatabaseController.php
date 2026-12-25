<?php

namespace Modules\Channels\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\FieldModel;
use Modules\Channels\Services\CatalogFields;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\DatabaseSource;
use Modules\Channels\Services\Erps;

/** Shows what the database of an ERP has, to choose the view and the fields without knowing their names by heart. */
class DatabaseController extends BaseController
{
    use AnswersForms;

    private const SAMPLE = 5;

    public function show(int $id): string
    {
        $channel = $this->channel($id);
        $data = ['error' => null, 'names' => [], 'columns' => [], 'rows' => [], 'fields' => []];
        try {
            $source = new DatabaseSource($channel);
            $data['names'] = $source->names();
            if ((string) $channel['db_view'] !== '') {
                $data['columns'] = $source->columns();
                $data['fields'] = $this->suggested($channel, $data['columns']);
                $data['rows'] = $source->read(null, self::SAMPLE);
            }
        } catch (ChannelException $error) {
            $data['error'] = $error->getMessage();
        }

        return view('Modules\Channels\Views\database', $data + [
            'title' => lang('Channels.database'),
            'channel' => $channel,
            'titles' => (new CatalogFields())->titles(),
        ]);
    }

    public function view(int $id)
    {
        $channel = $this->channel($id);
        $page = "channels/{$id}/database";
        $view = $this->request->getPost('view');
        if (!is_string($view) || !preg_match(DatabaseSource::VIEW, $view)) {
            return $this->refuse($page, lang('Channels.needs_view'));
        }
        model(ChannelModel::class, false)->update($channel['id'], ['db_view' => $view]);

        return $this->done($page, lang('Catalog.saved'));
    }

    /** Adds the suggested fields that the channel does not have yet. */
    public function fields(int $id)
    {
        $channel = $this->channel($id);
        try {
            $suggested = $this->suggested($channel, (new DatabaseSource($channel))->columns());
        } catch (ChannelException $error) {
            return $this->refuse("channels/{$id}/database", $error->getMessage());
        }
        $fields = FieldsController::make()->of($channel);
        $total = 0;
        foreach ($suggested as $field => $column) {
            $saved = $fields->write(['field' => $field, 'path' => $column], null, ['channel_id' => $id]);
            $total += $saved['errors'] === [] ? 1 : 0;
        }

        return $this->done("channels/{$id}", lang('Channels.fields_added', [$total]));
    }

    /** @return array<string, string> Our field => column, without those already chosen. */
    private function suggested(array $channel, array $columns): array
    {
        $titles = [];
        foreach ((new CatalogFields())->all() as $key => $field) {
            if (empty($field['export']) && !isset($field['translation'])) {
                $titles[$key] = $field['title'];
            }
        }
        $used = array_column(model(FieldModel::class, false)->where('channel_id', $channel['id'])->findAll(), 'field');

        return array_diff_key(Erps::match((string) $channel['erp'], array_map(strval(...), array_keys($columns)), $titles), array_flip($used));
    }

    private function channel(int $id): array
    {
        return model(ChannelModel::class, false)->where('connection', 'mssql')->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }
}
