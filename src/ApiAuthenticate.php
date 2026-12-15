<?php

namespace Doppar\Flarion;

use Phaseolies\Support\Facades\Str;
use Phaseolies\Session\Contracts\StatefulSession;
use Phaseolies\Http\Request;
use Phaseolies\Auth\Authable;
use Doppar\Flarion\PersonalAccessToken;

class ApiAuthenticate
{
    /**
     * The currently authenticated user.
     *
     * @var \Phaseolies\Auth\Authable|null
     */
    protected $user;

    /**
     * The current access token.
     *
     * @var \Doppar\Flarion\PersonalAccessToken|null
     */
    protected $token;

    /**
     * The request the user and token were resolved for.
     *
     * @var \Phaseolies\Http\Request|null
     */
    protected ?Request $request = null;

    /**
     * Determine if the request is authenticated.
     *
     * @return bool
     */
    public function check(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the currently authenticated user.
     *
     * @return \Phaseolies\Auth\Authable|null
     */
    public function user()
    {
        $this->forgetPreviousRequest();

        if ($this->user !== null) {
            return $this->user;
        }

        $token = $this->getTokenFromRequest();

        if (!$token) {
            return $this->sessionUser();
        }

        $accessToken = PersonalAccessToken::findToken($token);

        if (!$accessToken || !$this->isValidAccessToken($accessToken)) {
            return null;
        }

        $owner = $accessToken->tokenable;

        if (!$owner || !method_exists($owner, 'withAccessToken')) {
            return null;
        }

        $this->token = $accessToken;
        $this->token->fill(['last_used_at' => now()]);
        $this->token->save();

        return $this->user = $owner->withAccessToken($accessToken);
    }

    /**
     * Get the first-party user signed in through the session.
     *
     * @return \Phaseolies\Auth\Authable|null
     */
    protected function sessionUser()
    {
        $session = session();

        if (!$session instanceof StatefulSession || !$session->isStateful()) {
            return null;
        }

        foreach ((array) config('flarion.session_actors', ['web']) as $actor) {
            $user = app('auth')->actor($actor)->sessionUser();

            if (
                $user instanceof Authable &&
                method_exists($user, 'withSessionAccess') &&
                Actors::forModel($user::class) !== null
            ) {
                return $user->withSessionAccess();
            }
        }

        return null;
    }

    /**
     * Forget the user of an earlier request served by the same process.
     *
     * @return void
     */
    protected function forgetPreviousRequest(): void
    {
        $request = app()->has('request') ? request() : null;

        if ($this->request !== $request) {
            $this->user = $this->token = null;
            $this->request = $request;
        }
    }

    /**
     * Get the name of the actor the request is authenticated as.
     *
     * @return string|null
     */
    public function actor(): ?string
    {
        $user = $this->user();

        if ($user === null) {
            return null;
        }

        return $this->token !== null ? $this->token->actor : Actors::forModel($user::class);
    }

    /**
     * Get the token from the request.
     *
     * @return string|null
     */
    protected function getTokenFromRequest()
    {
        foreach ((array) config('flarion.token_sources', ['header']) as $source) {
            $token = match ($source) {
                'header' => $this->getBearerToken(),
                'input' => request()->input('api_token'),
                'cookie' => cookie()->get('api_token'),
                default => null,
            };

            if (!empty($token)) {
                return $token;
            }
        }

        return null;
    }

    /**
     * Get the bearer token from the request headers.
     *
     * @return string|null
     */
    protected function getBearerToken()
    {
        return request()->bearerToken();
    }

    /**
     * Determine if the provided access token is valid.
     *
     * @param \Doppar\Flarion\PersonalAccessToken|null $accessToken
     * @return bool
     */
    protected function isValidAccessToken($accessToken)
    {
        if (!$accessToken) {
            return false;
        }

        if (!Actors::has((string) $accessToken->actor)) {
            return false;
        }

        $tokenPrefix = config('flarion.token_prefix', '');

        if ($tokenPrefix && !Str::startsWith($accessToken->token, $tokenPrefix)) {
            return false;
        }

        return true;
    }

    /**
     * Get the current access token, or null for a first-party session.
     *
     * @return \Doppar\Flarion\PersonalAccessToken|null
     */
    public function token()
    {
        return $this->token;
    }
}
