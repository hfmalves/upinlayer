<?php

namespace App\Controllers\Settings\Audit;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;

class AuditController extends BaseController
{
    public function index()
    {
        $filters = audit_filters($this->request);
        $logs = model(AuditLogModel::class)->search($filters);
        if ($this->request->getGet('export')) {
            return audit_csv($logs, null);
        }

        return view('settings/audit/index', [
            'inlineSettingsBack' => true,
            'title' => lang('Audit.title'),
            'filters' => $filters,
            'logs' => $logs->paginate($filters['size']),
            'pager' => $logs->pager,
        ]);
    }
}
