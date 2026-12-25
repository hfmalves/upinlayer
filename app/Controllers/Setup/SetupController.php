<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Services\SetupSteps;

/** The first steps of a company, one by one. */
class SetupController extends BaseController
{
    use AnswersForms;

    public function index(): string
    {
        $setup = new SetupSteps();

        return view('setup/index', ['title' => lang('Setup.title'), 'steps' => $setup->all(), 'hidden' => $setup->isHidden()]);
    }

    public function skip()
    {
        $key = $this->request->getPost('step');
        $skip = $this->request->getPost('skip') === '1';

        return is_string($key) && (new SetupSteps())->skip($key, $skip)
            ? $this->done('setup', lang('Setup.saved'))
            : $this->refuse('setup', lang('Setup.not_found'));
    }

    public function hide()
    {
        $hidden = $this->request->getPost('hidden') === '1';
        (new SetupSteps())->hide($hidden);

        return $this->done($hidden ? 'dashboard' : 'setup', lang($hidden ? 'Setup.hidden' : 'Setup.saved'));
    }
}
