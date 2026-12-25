<?php

namespace Modules\Channels\Jobs;

use App\Jobs\Job;
use App\Services\TeamEmails;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\RunModel;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\Runs;

/** Import made by the worker, in the company of the channel. Repeating it only updates the same products. */
class ImportProducts implements Job
{
    public function handle(array $payload): void
    {
        $id = (int) $payload['run'];
        $run = model(RunModel::class, false)->find($id);
        $channel = $run ? model(ChannelModel::class, false)->find($run['channel_id']) : null;
        if (!$channel || !in_array($run['status'], ['queued', 'running'], true)) {
            return;
        }
        // The errors are written in the language of whoever asked for the import.
        $language = service('language');
        $locale = $language->getLocale();
        $language->setLocale($payload['locale']);
        $path = $payload['file'] === null ? null : Runs::kept($payload['file']);
        model(RunModel::class, false)->update($id, ['status' => 'running']);
        try {
            Runs::finish($id, Runs::import($channel, $path, $id));
        } catch (ChannelException $error) {
            Runs::finish($id, ['errors' => [$error->getMessage()]]);
        } catch (\Throwable $error) {
            log_message('error', '[channels] ' . $error->getMessage());
            Runs::finish($id, ['errors' => [lang('Catalog.save_error')]]);
        } finally {
            $language->setLocale($locale);
            if ($path !== null) {
                @unlink($path);
            }
        }
        $this->warn($channel, model(RunModel::class, false)->find($id), (int) ($payload['user'] ?? 0));
    }

    /** Whoever asked for the import already left the page, so the problems go by email. */
    private function warn(array $channel, array $run, int $user): void
    {
        if ($user === 0 || $run['status'] === 'done') {
            return;
        }
        $page = 'channels/' . $channel['id'];
        TeamEmails::send([$user], 'channel.failed', [
            'channel_name' => esc($channel['name']),
            'created' => (string) $run['created'],
            'updated' => (string) $run['updated'],
            'failed' => (string) $run['failed'],
        ], $page);
        service('notifications')->notify([$user], 'Channels.notice_failed', [$channel['name']], $page, 'bi-plug');
    }
}
