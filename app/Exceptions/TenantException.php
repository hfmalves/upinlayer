<?php

namespace App\Exceptions;

/** Company data was used without a company, or with the wrong one. Always a programming error. */
class TenantException extends \RuntimeException
{
}
