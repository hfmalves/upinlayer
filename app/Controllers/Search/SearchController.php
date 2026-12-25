<?php

namespace App\Controllers\Search;

use App\Controllers\BaseController;
use App\Services\Search;

class SearchController extends BaseController
{
    public function index()
    {
        $text = $this->request->getGet('q');

        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setJSON(['groups' => is_string($text) ? (new Search())->find($text) : []]);
    }
}
