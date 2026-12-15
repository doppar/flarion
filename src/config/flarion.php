<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Expiration Minutes
    |--------------------------------------------------------------------------
    |
    | This value controls the number of minutes until an issued token will be
    | considered expired. This will override any values set in the token's
    | "expires_at" attribute, but first-party sessions are not affected.
    |
    */

    'expiration' => null,

    /*
    |--------------------------------------------------------------------------
    | Token Prefix
    |--------------------------------------------------------------------------
    |
    | Flarion can prefix new tokens in order to take advantage of numerous
    | security scanning initiatives maintained by open source platforms
    | that notify developers if they commit tokens into repositories.
    |
    | See: https://docs.github.com/en/code-security/secret-scanning/about-secret-scanning
    |
    */

    'token_prefix' => env('FLARION_TOKEN_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Token Sources
    |--------------------------------------------------------------------------
    |
    | Where Flarion looks for the token on an incoming request, in order.
    | Only the "Authorization: Bearer" header is enabled by default.
    |
    |   header - "Authorization: Bearer <token>" (recommended)
    |   input  - "api_token" in the request body or query string. Query
    |            strings can leak into logs and referrers, so prefer the
    |            body, and only for clients that cannot set headers.
    |   cookie - "api_token" cookie. Browsers send cookies automatically, so
    |            add your own CSRF protection to state-changing routes.
    |
    */

    'token_sources' => ['header'],

    /*
    |--------------------------------------------------------------------------
    | Token Actors
    |--------------------------------------------------------------------------
    |
    | Each actor maps a name to an Authable model that is allowed to own API
    | tokens. Add as many actors as you need, such as "api" for customers and
    | "admin" for staff. The model must use the Tokenable trait. A token only
    | authenticates as the actor it was issued for.
    |
    */

    'actors' => [
        'api' => [
            'model' => 'App\\Models\\User',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Actor
    |--------------------------------------------------------------------------
    |
    | The actor used when several actors share one model, or when a token is
    | created without naming an actor.
    |
    */

    'default' => 'api',

    /*
    |--------------------------------------------------------------------------
    | Stateful Domains
    |--------------------------------------------------------------------------
    |
    | Requests from these domains may authenticate with the session cookie
    | once the EnsureFrontendRequestsAreStateful middleware is in your "api"
    | group. The domain that serves the API is always included. Add the port
    | when it is not the default one, and use "*" as a wildcard.
    |
    | Example: FLARION_STATEFUL_DOMAINS="localhost:5173,*.example.com"
    |
    */

    'stateful' => array_filter(array_map('trim', explode(',', (string) env('FLARION_STATEFUL_DOMAINS', '')))),

    /*
    |--------------------------------------------------------------------------
    | Session Actors
    |--------------------------------------------------------------------------
    |
    | The actors of config/auth.php whose session can authenticate a stateful
    | request. They are tried in order and the first signed in user is used.
    | Their model must also be listed in the token actors above.
    |
    */

    'session_actors' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | CSRF Cookie URI
    |--------------------------------------------------------------------------
    |
    | A frontend calls this route before signing in to receive the XSRF-TOKEN
    | cookie. Set it to null to leave the route out.
    |
    */

    'csrf_cookie_uri' => '/flarion/csrf-cookie',
];
