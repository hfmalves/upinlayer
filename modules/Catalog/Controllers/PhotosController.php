<?php

namespace Modules\Catalog\Controllers;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Services\Files\FileException;
use App\Services\Plans\PlanLimits;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Models\PhotoModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Services\Photos;

/** Photos in the page of a product. */
class PhotosController extends BaseController
{
    use AnswersForms;

    private const MAX = 30;

    /** For who works in the company, even before the product is ready. */
    public function show(string $uuid)
    {
        $photo = model(PhotoModel::class, false)->where('file_uuid', $uuid)->first();

        return ($photo ? Photos::send($photo, $this->response, 'private, max-age=3600') : null) ?? throw PageNotFoundException::forPageNotFound();
    }

    public function store(int $product)
    {
        $page = 'catalog/products/' . $product;
        if (!model(ProductModel::class, false)->find($product)) {
            return $this->refuse('catalog/products', lang('Catalog.not_found'));
        }
        $files = array_filter($this->request->getFileMultiple('photos') ?? [], static fn ($file): bool => $file->getError() !== UPLOAD_ERR_NO_FILE);
        if ($files === []) {
            return $this->refuse($page, lang('Catalog.choose_photos'));
        }
        $photos = Photos::of([$product])[$product] ?? [];
        if (count($photos) + count($files) > self::MAX) {
            return $this->refuse($page, lang('Catalog.too_many_photos', [self::MAX]));
        }
        $refused = PlanLimits::refuses(PhotoModel::class, count($files));
        if ($refused !== null) {
            return $this->refuse($page, $refused);
        }
        $position = (int) (end($photos)['position'] ?? 0);
        $wrong = [];
        foreach ($files as $file) {
            // The files service checks what is really inside.
            if ($file->isValid() && @getimagesize($file->getTempName()) === false) {
                $wrong[] = $file->getClientName() . ': ' . lang('Catalog.only_photos');
                continue;
            }
            try {
                $saved = service('files')->upload($file, Photos::ENTITY, $product, 'catalog.products.view');
            } catch (FileException $error) {
                $wrong[] = $file->getClientName() . ': ' . $error->getMessage();
                continue;
            }
            model(PhotoModel::class, false)->insert([
                'product_id' => $product,
                'file_id' => $saved['id'],
                'file_uuid' => $saved['uuid'],
                'position' => ++$position,
            ]);
        }
        if (count($wrong) === count($files)) {
            return $this->refuse($page, implode(' ', $wrong));
        }

        return $this->done($page, $wrong === [] ? lang('Catalog.saved') : implode(' ', $wrong), $wrong !== []);
    }

    /** Puts a photo in the first place. */
    public function first(int $product, int $id)
    {
        $page = 'catalog/products/' . $product;
        $photos = array_column(Photos::of([$product])[$product] ?? [], null, 'id');
        if (!isset($photos[$id])) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        $position = 1;
        foreach ([$id => $photos[$id]] + $photos as $photo) {
            if ((int) $photo['position'] !== $position) {
                model(PhotoModel::class, false)->update($photo['id'], ['position' => $position]);
            }
            $position++;
        }

        return $this->done($page, lang('Catalog.saved'));
    }

    public function delete(int $product, int $id)
    {
        $page = 'catalog/products/' . $product;
        $photo = model(PhotoModel::class, false)->where('product_id', $product)->find($id);
        if (!$photo) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        model(PhotoModel::class, false)->delete($id);
        service('files')->delete((int) $photo['file_id']);

        return $this->done($page, lang('Catalog.deleted'));
    }
}
