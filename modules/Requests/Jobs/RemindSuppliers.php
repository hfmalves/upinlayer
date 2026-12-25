<?php

namespace Modules\Requests\Jobs;

use App\Jobs\Job;
use App\Modules\ModuleCompanies;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Services\SupplierLink;

/** Reminds the suppliers from three days before the deadline, at most once every three days and for one month. */
class RemindSuppliers implements Job
{
    public function handle(array $payload): void
    {
        ModuleCompanies::each('requests', static function (): void {
            helper('platform');
            $limit = date('Y-m-d H:i:s', strtotime('-3 days'));
            $requests = model(RequestModel::class, false)
                ->where('status', 'sent')
                ->where('due_date <=', date('Y-m-d', strtotime('+3 days')))
                ->where('due_date >=', date('Y-m-d', strtotime('-30 days')))
                ->where('sent_at <', date('Y-m-d H:i:s', strtotime('-1 day')))
                ->groupStart()->where('reminded_at', null)->orWhere('reminded_at <', $limit)->groupEnd()
                ->findAll();
            foreach ($requests as $request) {
                if (SupplierLink::email($request, 'supplier.reminder')) {
                    model(RequestModel::class, false)->update($request['id'], ['reminded_at' => date('Y-m-d H:i:s')]);
                }
            }
        });
    }
}
