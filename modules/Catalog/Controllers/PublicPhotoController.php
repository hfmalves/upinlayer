<?php

namespace Modules\Catalog\Controllers;

use App\Controllers\BaseController;
use App\Modules\PublicPage;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Models\PhotoModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Services\Photos;

/** Photo for shops, partners and the public passport. Products in preparation keep theirs private. */
class PublicPhotoController extends BaseController implements PublicPage
{
    public function show(string $uuid)
    {
        $photo = model(PhotoModel::class, false)->acrossTenants()->where('file_uuid', $uuid)->first();
        $answer = $photo === null ? null : service('tenantContext')->run((int) $photo['client_id'], function () use ($photo) {
            $product = model(ProductModel::class, false)->find($photo['product_id']);

            return $product && $product['status'] !== 'draft' ? Photos::send($photo, $this->response, 'public, max-age=86400') : null;
        });

        return $answer ?? throw PageNotFoundException::forPageNotFound();
    }
}
