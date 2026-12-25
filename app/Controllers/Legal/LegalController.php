<?php

namespace App\Controllers\Legal;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Services\Legal\LegalDocuments;
use App\Services\Platform\SupportAccess;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\App;

/** The legal texts for everyone, and their acceptance by the owner of a company. */
class LegalController extends BaseController
{
    use AnswersForms;

    public function show(string $type): string
    {
        $locale = $this->request->getGet('lang');
        if (is_string($locale) && in_array($locale, config(App::class)->supportedLocales, true)) {
            session()->set('locale', $locale);
            $this->request->setLocale($locale);
            service('language')->setLocale($locale);
        }
        $documents = new LegalDocuments();
        $document = $documents->published($type, $this->request->getLocale()) ?? throw PageNotFoundException::forPageNotFound();

        return view('legal/show', [
            'title' => $document['title'],
            'company' => brand()->name,
            'document' => $document,
            'translated' => $document['locale'] === $this->request->getLocale(),
            'canAccept' => $this->canAccept() && service('tenantContext')->run(
                $this->clientId(),
                static fn (): bool => in_array($type, $documents->pending(), true),
            ),
        ]);
    }

    public function accept(string $type)
    {
        $page = 'legal/' . $type;
        $user = session('auth.user');
        if (!$this->canAccept()) {
            return $this->refuse($page, lang('Legal.only_owner'));
        }
        $done = service('tenantContext')->run($this->clientId(), fn (): bool => (new LegalDocuments())->accept(
            $type,
            (int) $this->request->getPost('version'),
            $user,
            $this->request->getLocale(),
            $this->request->getIPAddress(),
        ));

        return $done ? $this->done('dashboard', lang('Legal.accepted')) : $this->refuse($page, lang('Legal.changed'));
    }

    private function canAccept(): bool
    {
        $id = (int) (session('auth.user.id') ?? 0);

        return session('auth.logged_in') && $id > 0 && !(new SupportAccess())->isOpen() && (new LegalDocuments())->isOwner($this->clientId(), $id);
    }

    private function clientId(): int
    {
        return (int) session('auth.user.client_id');
    }
}
