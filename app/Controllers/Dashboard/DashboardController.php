<?php

namespace App\Controllers\Dashboard;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index(): string
    {
        return view('dashboard/index', ['title' => lang('Admin/Dashboard.page_title')]);
    }
}
