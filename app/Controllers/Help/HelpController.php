<?php

namespace App\Controllers\Help;

use App\Controllers\BaseController;
use App\Services\Manual;

class HelpController extends BaseController
{
    public function index(): string
    {
        return view('help/index', ['title' => lang('Shell.help_manual'), 'chapters' => (new Manual())->chapters()]);
    }
}
