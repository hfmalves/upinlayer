<?php

namespace App\Modules;

/**
 * Marks the few controllers of a module that open without an account, such as the page of a passport. ModuleFilter does
 * not ask them for sign-in nor for the plan: each one has to check by itself what it can show.
 */
interface PublicPage
{
}
