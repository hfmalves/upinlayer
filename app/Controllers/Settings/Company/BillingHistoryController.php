<?php

namespace App\Controllers\Settings\Company;

use App\Controllers\BaseController;
use App\Models\Clients\ClientBillingHistoryModel;
use App\Services\Billing\BillingDocuments;
use CodeIgniter\Exceptions\PageNotFoundException;

class BillingHistoryController extends BaseController
{
    private function repository(): ClientBillingHistoryModel
    {
        return new ClientBillingHistoryModel();
    }

    public function download(int $id, string $kind)
    {
        if (!auth_can('settings.company.view')) {
            return $this->response->setStatusCode(403)->setBody(lang('Common.access_denied'));
        }
        if (!in_array($kind, BillingDocuments::KINDS, true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $clientId = (int) current_tenant_id();
        $entry = $this->repository()->owned($clientId, $id);
        $path = $entry ? (new BillingDocuments())->path($clientId, $id, $entry[$kind . '_file']) : null;
        if (!$path) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->download($path, null)
            ->setFileName($kind . '-' . $id . '.pdf')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }
}
