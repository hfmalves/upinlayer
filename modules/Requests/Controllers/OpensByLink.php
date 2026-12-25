<?php

namespace Modules\Requests\Controllers;

use Config\App;

/** Pages that a supplier opens with a signed address: the company and the language come from the request. */
trait OpensByLink
{
    private function inCompany(array $request, callable $task): mixed
    {
        $locale = $this->request->getGet('lang');
        if (!in_array($locale, config(App::class)->supportedLocales, true)) {
            $locale = session('locale') ?? $request['locale'];
        } else {
            session()->set('locale', $locale);
        }
        $this->request->setLocale($locale);
        service('language')->setLocale($locale);

        return service('tenantContext')->run((int) $request['client_id'], $task);
    }

    /** The address is the key: it is not kept by the browser nor told to other sites. */
    private function keepPrivate(): void
    {
        $this->response->setHeader('Cache-Control', 'private, no-store')->setHeader('Referrer-Policy', 'no-referrer');
    }
}
