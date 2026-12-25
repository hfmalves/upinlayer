<?php

namespace Modules\Evidence\Jobs;

use App\Jobs\Job;
use App\Modules\ModuleCompanies;
use Modules\Evidence\Models\DocumentModel;

/** Warns once 30 days before an approved document expires, and once more when it does. */
class NotifyExpiring implements Job
{
    private const DAYS = 30;

    public function handle(array $payload): void
    {
        ModuleCompanies::each('evidence', static function (): void {
            $today = date('Y-m-d');
            $documents = model(DocumentModel::class, false)
                ->where(['status' => 'approved', 'expires_at IS NOT NULL' => null])
                ->where('expires_at <=', date('Y-m-d', strtotime('+' . self::DAYS . ' days')))
                ->findAll();
            $users = $documents === [] ? [] : ModuleCompanies::usersWho('evidence.documents.update');
            foreach ($documents as $document) {
                $notice = $document['expires_at'] < $today ? 'expired' : 'soon';
                if ($document['notice'] === $notice || $users === []) {
                    continue;
                }
                service('notifications')->notify(
                    $users,
                    'Evidence.notice_' . $notice,
                    [$document['name'], $document['expires_at']],
                    'evidence/documents/' . $document['id'],
                    'bi-patch-exclamation',
                );
                model(DocumentModel::class, false)->update($document['id'], ['notice' => $notice]);
            }
        });
    }
}
