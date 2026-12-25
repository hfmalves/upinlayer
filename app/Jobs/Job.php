<?php

namespace App\Jobs;

/** Work done outside the page request. It may run more than once, so repeating it must be harmless. */
interface Job
{
    /** Throwing an exception makes it try again later. */
    public function handle(array $payload): void;
}
