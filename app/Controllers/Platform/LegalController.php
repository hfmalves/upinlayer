<?php

namespace App\Controllers\Platform;

use App\Models\Legal\LegalAcceptancesModel;
use App\Services\Legal\LegalDocuments;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\App;

class LegalController extends PlatformController
{
    private const MAX = 60000;

    public function index(string $type = 'terms'): string
    {
        $documents = $this->documents($type);

        return view('platform/legal/index', [
            'title' => lang('Legal.title'),
            'type' => $type,
            'types' => LegalDocuments::TYPES,
            'draft' => $documents->draft($type),
            'missing' => $documents->missing($type),
            'current' => LegalDocuments::current()[$type] ?? null,
            'accepted' => $this->accepted($type),
        ]);
    }

    public function save(string $type)
    {
        $documents = $this->documents($type);
        $titles = $this->request->getPost('title');
        $bodies = $this->request->getPost('body');
        $texts = [];
        foreach (config(App::class)->supportedLocales as $locale) {
            $title = trim(is_string($titles[$locale] ?? null) ? $titles[$locale] : '');
            $body = trim(str_replace("\r", '', is_string($bodies[$locale] ?? null) ? $bodies[$locale] : ''));
            if (mb_strlen($title) > 190 || strlen($body) > self::MAX) {
                return $this->refuse('admin/legal/' . $type, lang('Legal.too_long', [strtoupper($locale)]));
            }
            $texts[$locale] = ['title' => $title, 'body' => $body];
        }
        $documents->save($type, $texts);
        if ($this->request->getPost('publish') !== '1') {
            return $this->done('admin/legal/' . $type, lang('Legal.saved'));
        }
        $missing = $documents->missing($type);
        if ($missing !== []) {
            return $this->done('admin/legal/' . $type, lang('Legal.not_published') . ' ' . implode(' · ', array_slice($missing, 0, 3)), true);
        }
        $version = $documents->publish($type);
        service('audit')->record('published', 'legal_documents', null, [], lang('Legal.' . $type) . ' ' . $version);

        return $this->done('admin/legal/' . $type, lang('Legal.published', [$version]));
    }

    private function documents(string $type): LegalDocuments
    {
        return in_array($type, LegalDocuments::TYPES, true) ? new LegalDocuments() : throw PageNotFoundException::forPageNotFound();
    }

    /** Companies that accepted the public version. */
    private function accepted(string $type): ?int
    {
        $version = LegalDocuments::current()[$type] ?? null;

        return $version === null || !in_array($type, LegalDocuments::ACCEPTED, true)
            ? null
            : model(LegalAcceptancesModel::class)->acrossTenants()->where(['type' => $type, 'version' => $version])->countAllResults();
    }
}
