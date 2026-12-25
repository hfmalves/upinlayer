<?php

namespace Modules\Passports\Controllers;

use App\Controllers\BaseController;
use App\Modules\PublicPage;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\App;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Services\Photos;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Models\VersionModel;
use Modules\Passports\Services\PassportContent;

/**
 * Page opened by the code of a product, for people and, with ?format=json, for systems. It does not depend on the plan
 * of the company, because the product was already sold with this address.
 */
class PublicPassportController extends BaseController implements PublicPage
{
    public function show(string $uid, ?string $number = null)
    {
        $passport = model(PassportModel::class, false)->acrossTenants()->where('uid', $uid)->first();
        if (!$passport || !$passport['current_version']) {
            throw PageNotFoundException::forPageNotFound();
        }
        $locale = $this->useLocale();

        return service('tenantContext')->run((int) $passport['client_id'], function () use ($passport, $number, $locale) {
            $versions = model(VersionModel::class, false)
                ->where(['passport_id' => $passport['id'], 'published_at IS NOT NULL' => null])
                ->orderBy('version', 'DESC')
                ->findAll();
            $versions = array_column($versions, null, 'version');
            $version = $versions[(int) ($number ?? $passport['current_version'])] ?? throw PageNotFoundException::forPageNotFound();
            $withdrawn = $passport['status'] === 'withdrawn';
            $content = PassportContent::visible(json_decode($version['payload'], true, 512, JSON_THROW_ON_ERROR), $locale);
            $company = db_connect()->table('clients')->select('name')->where('id', $passport['client_id'])->get()->getRowArray();
            $this->response->setHeader('Vary', 'Accept, Accept-Language, Cookie');
            $accept = $this->request->getHeaderLine('Accept');
            if ($this->request->getGet('format') === 'json' || (str_contains($accept, 'json') && !str_contains($accept, 'text/html'))) {
                return $this->response->setHeader('Access-Control-Allow-Origin', '*')->setJSON([
                    'version' => (int) $version['version'],
                    'current_version' => (int) $passport['current_version'],
                    'status' => $withdrawn ? 'withdrawn' : 'published',
                    'published_at' => $version['published_at'],
                    'checksum' => $version['checksum'],
                    'company' => $company['name'],
                ] + $content);
            }

            return view('Modules\Passports\Views\public', [
                'title' => $content['name'],
                'company' => $company['name'],
                'passport' => $passport,
                'content' => $content,
                'version' => $version,
                'versions' => $versions,
                'withdrawn' => $withdrawn,
                'photos' => $this->photos((int) $passport['product_id']),
            ]);
        });
    }

    /** @return list<string> Addresses of the current photos, which are not part of what was approved. */
    private function photos(int $product): array
    {
        if ((model(ProductModel::class, false)->find($product)['status'] ?? 'draft') === 'draft') {
            return [];
        }

        return array_map(
            static fn (array $photo): string => site_url('photo/' . $photo['file_uuid']),
            array_slice(Photos::of([$product])[$product] ?? [], 0, 4),
        );
    }

    /** The language chosen in the page or, the first time, the one of the browser. */
    private function useLocale(): string
    {
        $supported = config(App::class)->supportedLocales;
        $asked = $this->request->getGet('lang');
        if (in_array($asked, $supported, true)) {
            session()->set('locale', $asked);
            $locale = $asked;
        } elseif (session('locale') !== null) {
            return $this->request->getLocale();
        } else {
            $locale = config(App::class)->defaultLocale;
            foreach (explode(',', $this->request->getHeaderLine('Accept-Language')) as $language) {
                $code = strtolower(substr(trim($language), 0, 2));
                $code = $code === 'zh' ? 'ch' : $code;
                if (in_array($code, $supported, true)) {
                    $locale = $code;
                    break;
                }
            }
        }
        $this->request->setLocale($locale);
        service('language')->setLocale($locale);

        return $locale;
    }
}
