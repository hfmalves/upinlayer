<?php

namespace Modules\Channels\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use Modules\Catalog\Services\Translations;
use Modules\Channels\Jobs\ImportProducts;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\RunModel;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\Connection;
use Modules\Channels\Services\Feed;
use Modules\Channels\Services\ProductExport;
use Modules\Channels\Services\Runs;
use Modules\Channels\Services\Spreadsheet;

/** Runs the imports and exports of a channel, and keeps the result in its history. */
class TransfersController extends BaseController
{
    use AnswersForms;

    private const MAX_SECONDS = 600;

    /** Connections without an address: the file goes through the browser. */
    private const FILES = ['file', 'sheet'];
    private const SMALL = 200000;

    public function import(int $id)
    {
        $page = 'channels/' . $id;
        $channel = $this->channel($id, 'import');
        if (!$channel || !auth_can('catalog.products.create') || !auth_can('catalog.products.update')) {
            return $this->refuse($page, lang('Channels.unavailable'));
        }
        $running = model(RunModel::class, false)
            ->where(['channel_id' => $id, 'direction' => 'import'])
            ->whereIn('status', ['queued', 'running'])
            ->where('updated_at >', date('Y-m-d H:i:s', time() - HOUR))
            ->countAllResults();
        if ($running > 0) {
            return $this->refuse($page, lang('Channels.already_running'));
        }
        try {
            $path = in_array($channel['connection'], self::FILES, true) ? $this->file() : null;
            // Small files answer at once; the others would keep the person waiting.
            if (($path === null || filesize($path) > self::SMALL) && service('jobs')->isReady()) {
                $file = $path === null ? null : Runs::keep($path);
                $run = Runs::start($id, 'import', 'queued');
                service('jobs')->dispatch(ImportProducts::class, ['run' => $run, 'file' => $file, 'locale' => $this->request->getLocale(), 'user' => (int) (auth_user()['id'] ?? 0)]);

                return $this->done($page, lang('Channels.in_background'));
            }
        } catch (ChannelException $error) {
            return $this->refuse($page, $error->getMessage());
        }
        set_time_limit(self::MAX_SECONDS);
        $run = Runs::start($id, 'import');
        try {
            $result = Runs::import($channel, $path, $run);
        } catch (ChannelException $error) {
            Runs::finish($run, ['errors' => [$error->getMessage()]]);

            return $this->refuse($page, $error->getMessage());
        } catch (\Throwable $error) {
            Runs::finish($run, ['errors' => [lang('Catalog.save_error')]]);
            throw $error;
        }
        Runs::finish($run, $result);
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
            $items = Translations::in($channel['locale'], static fn (): array => (new ProductExport($channel))->items());
            $sheet = $channel['connection'] === 'sheet';
            $content = $sheet
                ? Spreadsheet::write($items)
                : Feed::write($items, $channel['connection'] === 'api_json', (string) $channel['item_path']);
            if (!in_array($channel['connection'], self::FILES, true)) {
                (new Connection($channel))->deliver($content);
            }
        } catch (ChannelException $error) {
            Runs::finish(Runs::start($id, 'export'), ['errors' => [$error->getMessage()]]);

            return $this->refuse($page, $error->getMessage());
        }
        Runs::finish(Runs::start($id, 'export'), ['total' => count($items)]);
        if (!in_array($channel['connection'], self::FILES, true)) {
            return $this->done($page, lang('Channels.exported', [count($items)]));
        }
        helper('url');
        $name = (url_title($channel['name'], '-', true) ?: 'channel') . '-' . date('Y-m-d') . ($sheet ? '.csv' : '.xml');

        return $this->response->download($name, $content)->setContentType($sheet ? 'text/csv' : 'application/xml');
    }

    private function channel(int $id, string $direction): ?array
    {
        return model(ChannelModel::class)
            ->where('status', 'active')
            ->whereIn('direction', ['both', $direction])
            ->find($id);
    }

    /** @return string Path of the file that was sent. */
    private function file(): string
    {
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            throw new ChannelException(lang('Channels.choose_file'));
        }
        if ($file->getSize() > Feed::MAX_BYTES) {
            throw new ChannelException(lang('Channels.too_big', [Feed::MAX_BYTES / 1048576]));
        }

        return $file->getTempName();
    }
}
