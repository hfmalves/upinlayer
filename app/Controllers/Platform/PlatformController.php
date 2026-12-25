<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;

/** Base of the pages of the platform. */
abstract class PlatformController extends BaseController
{
    use AnswersForms;
}
