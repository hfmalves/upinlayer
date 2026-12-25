<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\Clients\ClientsModel;

/** Actions of every company and of the platform itself. */
class AuditController extends BaseController
{
    public function index()
    {
        $filters = audit_filters($this->request);
        $companies = array_column(
            model(ClientsModel::class)->select('id, name')->orderBy('name')->findAll(),
            'name',
            'id',
        );
        $logs = model(AuditLogModel::class)->acrossTenants()->search($filters, true);
        if ($filters['company'] === 'platform') {
            $logs->where('client_id', null);
        } elseif ((int) $filters['company'] > 0) {
            $logs->where('client_id', (int) $filters['company']);
        }

        if ($this->request->getGet('export')) {
            return audit_csv($logs, $companies);
        }

        return view('platform/audit/index', [
            'title' => lang('Audit.title'),
            'filters' => $filters,
            'companies' => $companies,
            'logs' => $logs->paginate($filters['size']),
            'pager' => $logs->pager,
        ]);
    }
}
