<?php

namespace Modules\Channels\Jobs;

use App\Jobs\Job;
use App\Modules\ModuleCompanies;
use App\Services\TeamEmails;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\RunModel;
use Modules\Channels\Models\ScheduleModel;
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
        $run = model(RunModel::class, false)->find($id);
        $this->warn($channel, $run, empty($payload['scheduled']) ? array_filter([(int) ($payload['user'] ?? 0)]) : $this->team($channel, $run));
    }

    /** An automatic import that keeps failing warns once, until it works again. @return list<int> */
    private function team(array $channel, array $run): array
    {
        $failed = $run['status'] !== 'done';
        $warned = (bool) $channel['import_warned'];
        if ($failed !== $warned) {
            model(ScheduleModel::class, false)->update($channel['id'], ['import_warned' => $failed ? 1 : 0]);
        }

        return $failed && !$warned ? ModuleCompanies::usersWho('channels.channels.update') : [];
    }

    /** Whoever asked for the import already left the page, so the problems go by email. @param list<int> $users */
    private function warn(array $channel, array $run, array $users): void
    {
        if ($users === [] || $run['status'] === 'done') {
            return;
        }
        $page = 'channels/' . $channel['id'];
        TeamEmails::send($users, 'channel.failed', [
            'channel_name' => esc($channel['name']),
            'created' => (string) $run['created'],
            'updated' => (string) $run['updated'],
            'failed' => (string) $run['failed'],
        ], $page);
        service('notifications')->notify($users, 'Channels.notice_failed', [$channel['name']], $page, 'bi-plug');
    }
}
