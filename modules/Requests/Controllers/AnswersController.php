<?php

namespace Modules\Requests\Controllers;

use App\Controllers\BaseController;
use App\Modules\ModuleCompanies;
use App\Modules\PublicPage;
use App\Services\Files\FileException;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\App;
use Modules\Catalog\Models\ProductModel;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Services\Questions;
use Modules\Requests\Services\SupplierLink;

/** Page where a supplier answers without an account. It only reaches the request of the address. */
class AnswersController extends BaseController implements PublicPage
{
    private const MAX_ANSWER = 2000;

    public function show(string $publicId, string $signature)
    {
        $request = $this->open($publicId, $signature);

        return $this->inCompany($request, function () use ($request): string {
            $this->response->setHeader('Cache-Control', 'private, no-store')->setHeader('Referrer-Policy', 'no-referrer');
            $items = $this->items($request);
            $products = array_filter(array_column($items, 'product_id'));
            $products = $products === [] ? [] : model(ProductModel::class, false)->select('id, name, sku')->whereIn('id', $products)->findAll();

            return view('Modules\Requests\Views\answer', [
                'title' => $request['title'],
                'company' => $request['company'],
                'request' => $request,
                'items' => $items,
                'products' => array_column($products, null, 'id'),
                'fields' => (new Questions())->fields(),
                'action' => current_url(),
                'errors' => session()->getFlashdata('answer_errors') ?? [],
            ]);
        });
    }

    public function save(string $publicId, string $signature)
    {
        $request = $this->open($publicId, $signature);
        $page = redirect()->to(current_url());
        if ($request['status'] !== 'sent') {
            return $page->with('error', lang('Requests.already_submitted'));
        }

        return $this->inCompany($request, function () use ($request, $page) {
            $submit = $this->request->getPost('submit') === '1';
            $answers = $this->request->getPost('answer');
            $dates = $this->request->getPost('expires_at');
            $errors = [];
            foreach ($this->items($request) as $item) {
                if ($item['status'] === 'accepted') {
                    continue;
                }
                $id = (int) $item['id'];
                $error = $this->answer($item, $answers[$id] ?? '', $dates[$id] ?? '', $submit);
                if ($error !== null) {
                    $errors[$id] = $error;
                }
            }
            if ($errors !== []) {
                return $page->with('answer_errors', $errors)->with('error', lang('Requests.check_answers'));
            }
            if (!$submit) {
                return $page->with('success', lang('Requests.draft_saved'));
            }
            model(RequestModel::class, false)->update($request['id'], ['status' => 'submitted', 'submitted_at' => date('Y-m-d H:i:s')]);
            service('notifications')->notify(
                ModuleCompanies::usersWho('requests.requests.update'),
                'Requests.notice_submitted',
                [$request['title']],
                'requests/' . $request['id'],
                'bi-reply',
            );

            return $page->with('success', lang('Requests.submitted'));
        });
    }

    /** Saves one answer. @return string|null What is wrong. */
    private function answer(array $item, mixed $answer, mixed $expires, bool $submit): ?string
    {
        $answer = is_string($answer) ? mb_substr(trim(mb_scrub($answer)), 0, self::MAX_ANSWER) : '';
        $options = (new Questions())->fields()[$item['field']]['options'] ?? null;
        if ($answer !== '' && $options !== null && !isset($options[$answer])) {
            return lang('Requests.choose_option');
        }
        $data = ['answer' => $answer === '' ? null : $answer];
        if (is_string($expires)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $expires);
            $data['expires_at'] = $date && $date->format('Y-m-d') === $expires ? $expires : null;
        }
        $file = $this->request->getFile('file.' . $item['id']);
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $stored = service('files')->upload($file, 'supplier_request_items', (int) $item['id'], 'requests.requests.view');
            } catch (FileException $error) {
                return $error->getMessage();
            }
            $data += ['file_uuid' => $stored['uuid'], 'file_name' => $stored['name']];
        }
        $hasFile = !empty($data['file_uuid']) || !empty($item['file_uuid']);
        // With a document, the text is optional when no field of the product waits for it.
        $missing = $item['needs_document'] && !$hasFile ? 'needs_document_error' : ($answer === '' && ($item['field'] || !$hasFile) ? 'needs_answer' : null);
        if ($submit && $missing === null) {
            $data['status'] = 'answered';
        }
        model(ItemModel::class, false)->update($item['id'], $data);

        return $submit && $missing !== null ? lang('Requests.' . $missing) : null;
    }

    private function open(string $publicId, string $signature): array
    {
        return SupplierLink::find($publicId, $signature) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function items(array $request): array
    {
        return model(ItemModel::class, false)->where('request_id', $request['id'])->orderBy('id')->findAll();
    }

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
}
