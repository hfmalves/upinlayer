<?php

namespace Modules\Channels\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\RunModel;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\Connection;
use Modules\Channels\Services\Feed;
use Modules\Channels\Services\ProductExport;
use Modules\Channels\Services\ProductImport;

/** Runs the imports and exports of a channel, and keeps the result in its history. */
class TransfersController extends BaseController
{
    use AnswersForms;

    private const MAX_SECONDS = 600;

    public function import(int $id)
    {
        $page = 'channels/' . $id;
        $channel = $this->channel($id, 'import');
        if (!$channel || !auth_can('catalog.products.create') || !auth_can('catalog.products.update')) {
            return $this->refuse($page, lang('Channels.unavailable'));
        }
        set_time_limit(self::MAX_SECONDS);
        try {
            $content = $channel['connection'] === 'file' ? $this->file() : (new Connection($channel))->receive();
            $items = Feed::read($content, $channel['connection'] === 'api_json', (string) $channel['item_path']);
            $result = (new ProductImport($channel))->run($items);
        } catch (ChannelException $error) {
            $this->record($id, 'import', ['errors' => [$error->getMessage()]]);

            return $this->refuse($page, $error->getMessage());
        }
        $this->record($id, 'import', $result);
        $message = lang('Channels.imported', [$result['created'], $result['updated'], $result['failed']]);

        return $this->done($page, $message, $result['failed'] > 0);
    }

    public function export(int $id)
    {
        $page = 'channels/' . $id;
        $channel = $this->channel($id, 'export');
        if (!$channel || !auth_can('catalog.products.view')) {
            return $this->refuse($page, lang('Channels.unavailable'));
        }
        set_time_limit(self::MAX_SECONDS);
        try {
            $items = (new ProductExport($channel))->items();
            $content = Feed::write($items, $channel['connection'] === 'api_json', (string) $channel['item_path']);
            if ($channel['connection'] !== 'file') {
                (new Connection($channel))->deliver($content);
            }
        } catch (ChannelException $error) {
            $this->record($id, 'export', ['errors' => [$error->getMessage()]]);

            return $this->refuse($page, $error->getMessage());
        }
        $this->record($id, 'export', ['total' => count($items)]);
        if ($channel['connection'] !== 'file') {
            return $this->done($page, lang('Channels.exported', [count($items)]));
        }
        helper('url');
        $name = (url_title($channel['name'], '-', true) ?: 'channel') . '-' . date('Y-m-d') . '.xml';

        return $this->response->download($name, $content)->setContentType('application/xml');
    }

    private function channel(int $id, string $direction): ?array
    {
        return model(ChannelModel::class)
            ->where('status', 'active')
            ->whereIn('direction', ['both', $direction])
            ->find($id);
    }

    private function file(): string
    {
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            throw new ChannelException(lang('Channels.choose_file'));
        }
        if ($file->getSize() > Feed::MAX_BYTES) {
            throw new ChannelException(lang('Channels.too_big', [Feed::MAX_BYTES / 1048576]));
        }

        return (string) file_get_contents($file->getTempName());
    }

    private function record(int $channel, string $direction, array $result): void
    {
        $errors = $result['errors'] ?? [];
        $total = $result['total'] ?? 0;
        $failed = $result['failed'] ?? 0;
        model(RunModel::class)->insert([
            'channel_id' => $channel,
            'direction' => $direction,
            'status' => $errors === [] ? 'done' : ($total > $failed ? 'partial' : 'failed'),
            'total' => $total,
            'created' => $result['created'] ?? 0,
            'updated' => $result['updated'] ?? 0,
            'failed' => $failed,
            'details' => $errors === [] ? null : json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
    }
}
