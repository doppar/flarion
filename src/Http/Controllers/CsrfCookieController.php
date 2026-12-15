<?php

namespace Doppar\Flarion\Http\Controllers;

use Phaseolies\Http\Response;
use Phaseolies\Http\Request;

class CsrfCookieController
{
    /**
     * Create the CSRF token, which the web middleware group sends as a cookie.
     *
     * @param Request $request
     * @return Response
     */
    public function show(Request $request): Response
    {
        $request->session()->token();

        return response()->noContent();
    }
}
