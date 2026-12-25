<?php

namespace App\Controllers\Files;

use App\Controllers\BaseController;
use App\Models\Files\FilesModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class FilesController extends BaseController
{
    public function download(string $uuid)
    {
        $file = model(FilesModel::class)->where('uuid', $uuid)->first();
        $path = $file && service('files')->canOpen($file) ? service('files')->path($file) : null;
        // The same answer for every case, so that nobody learns which documents exist.
        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->download($path, null)
            ->setFileName($file['name'])
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }
}
