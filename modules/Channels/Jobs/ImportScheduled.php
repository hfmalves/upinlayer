<?php

namespace Modules\Channels\Jobs;

use App\Jobs\Job;
use App\Modules\ModuleCompanies;
use App\Services\Plans\PlanStatus;
use App\Services\TeamEmails;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\ScheduleModel;
use Modules\Channels\Services\Runs;
use Modules\Channels\Services\Schedule;

/** Queues the imports whose time has come, in every company. */
class ImportScheduled implements Job
{
    public function handle(array $payload): void
    {
        ModuleCompanies::each('channels', static function (array $company): void {
            // A company that can only read does not receive anything, and the plan has to include it.
            if (PlanStatus::of($company)->isReadOnly() || !Schedule::isAllowed()) {
                return;
            }
            $now = date('Y-m-d H:i:s');
            $channels = model(ChannelModel::class, false)
                ->where('status', 'active')
                ->whereIn('direction', ['both', 'import'])
                ->whereIn('connection', Schedule::CONNECTIONS)
                ->where('next_import_at <=', $now)
                ->findAll();
            foreach ($channels as $channel) {
                // After a stop of the server it imports once, not once for each time that was missed.
                model(ScheduleModel::class, false)->update($channel['id'], ['next_import_at' => Schedule::next($channel)]);
                if (Runs::isBusy((int) $channel['id'])) {
                    continue;
                }
                $run = Runs::start((int) $channel['id'], 'import', 'queued');
                service('jobs')->dispatch(ImportProducts::class, ['run' => $run, 'file' => null, 'locale' => TeamEmails::locale(), 'scheduled' => true]);
            }
        });
    }
}
