<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Provides `$this->authorize(...)` for route model policy checks.
    use AuthorizesRequests;
}
