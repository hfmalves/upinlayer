<?php

namespace App\Services\Plans;

use App\Models\Clients\ClientsModel;
use App\Services\Platform\OwnerNotices;

/** Tells the owners that the plan is ending, has ended or now only allows reading. */
class PlanNotifier
{
    /** @return int Number of companies notified. Safe to run as often as needed. */
    public function run(?string $today = null): int
    {
        $total = 0;
        $companies = model(ClientsModel::class)
            ->directory(['status' => '1'])
            ->where('clients.plan_end_date IS NOT NULL')
            ->findAll();
        foreach ($companies as $company) {
            $status = PlanStatus::of($company, $today);
            $notice = $status->notice();
            if ($notice === null || $notice === $company['plan_notice']) {
                continue;
            }
            if ($this->notify($company, $status)) {
                model(ClientsModel::class)->update((int) $company['id'], ['plan_notice' => $notice]);
                $total++;
            }
        }

        return $total;
    }

    /** False when no owner could be reached, so that it is tried again on the next run. */
    private function notify(array $company, PlanStatus $status): bool
    {
        $notices = new OwnerNotices();
        $locale = $notices->locale($company);

        return $notices->send(
            $company,
            'plan.' . $status->state,
            [
                'plan_name' => esc($company['plan_name'] ?? ''),
                'end_date' => platform_date($status->endDate, false, $locale),
                'read_only_date' => platform_date($status->readOnlyDate, false, $locale),
            ],
            ['Plan.' . $status->state, [$status->endDate, $status->readOnlyDate], 'bi-clock-history'],
        );
    }
}
