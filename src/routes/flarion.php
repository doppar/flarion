<?php

use Doppar\Flarion\Http\Controllers\CsrfCookieController;
use Phaseolies\Support\Facades\Route;

if ($uri = config('flarion.csrf_cookie_uri')) {
    Route::get($uri, [CsrfCookieController::class, 'show']);
}
