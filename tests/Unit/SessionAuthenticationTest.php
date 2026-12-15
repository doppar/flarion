<?php

namespace Doppar\Flarion\Tests\Unit;

use Doppar\Flarion\ApiAuthenticate;
use Doppar\Flarion\Http\Middleware\AuthenticateApi;
use Doppar\Flarion\Tests\Support\Admin;
use Doppar\Flarion\Tests\Support\DatabaseTestCase;
use Doppar\Flarion\Tests\Support\User;
use Phaseolies\Config\Config;
use Phaseolies\DI\Container;
use Phaseolies\Http\Request;
use Phaseolies\Http\Response;
use Phaseolies\Support\CookieJar;

class SessionAuthenticationTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Container::getInstance()->instance('cookie', new CookieJar());
        $this->sendRequest();
    }

    private function sendRequest(?string $bearer = null): Request
    {
        $request = new Request();

        if ($bearer !== null) {
            $request->headers->set('Authorization', 'Bearer ' . $bearer);
        }

        Container::getInstance()->instance('request', $request);

        return $request;
    }

    private function statusFor(ApiAuthenticate $auth, string ...$parameters): int
    {
        return (new AuthenticateApi($auth))(new Request(), fn () => new Response('ok'), ...$parameters)->getStatusCode();
    }

    public function test_a_stateful_session_authenticates_its_user()
    {
        $user = $this->createUser();
        $this->session->enable();
        $this->session->put('user', $user->id);

        $auth = new ApiAuthenticate();

        $this->assertInstanceOf(User::class, $auth->user());
        $this->assertEquals($user->id, $auth->user()->id);
        $this->assertNull($auth->token());
        $this->assertSame('api', $auth->actor());
        $this->assertTrue($auth->user()->tokenCan('anything'));
        $this->assertNull($auth->user()->currentAccessToken());
    }

    public function test_a_session_that_was_not_turned_on_is_ignored()
    {
        $this->session->put('user', $this->createUser()->id);

        $this->assertFalse($this->session->isStateless());
        $this->assertFalse((new ApiAuthenticate())->check());
    }

    public function test_an_invalid_token_does_not_fall_back_to_the_session()
    {
        $this->session->enable();
        $this->session->put('user', $this->createUser()->id);
        $this->sendRequest('wrong');

        $this->assertFalse((new ApiAuthenticate())->check());
    }

    public function test_a_valid_token_wins_over_the_session()
    {
        $this->session->enable();
        $this->session->put('user', $this->createUser()->id);
        $owner = $this->createUser(['email' => 'owner@example.com']);
        $this->sendRequest($owner->createToken('cli', null, ['read'])->plainTextToken);

        $auth = new ApiAuthenticate();

        $this->assertEquals($owner->id, $auth->user()->id);
        $this->assertNotNull($auth->token());
        $this->assertFalse($auth->user()->tokenCan('write'));
    }

    public function test_the_middleware_accepts_a_session_and_still_checks_the_actor()
    {
        $this->session->enable();
        $this->session->put('user', $this->createUser()->id);
        $auth = new ApiAuthenticate();

        $this->assertSame(200, $this->statusFor($auth));
        $this->assertSame(200, $this->statusFor($auth, 'post-update'));
        $this->assertSame(200, $this->statusFor($auth, 'actor=api'));
        $this->assertSame(403, $this->statusFor($auth, 'actor=admin'));
    }

    public function test_another_session_actor_can_be_allowed()
    {
        $this->session->enable();
        $this->session->put('admin', $this->createAdmin()->id);

        $this->assertFalse((new ApiAuthenticate())->check());

        Config::set('flarion.session_actors', ['web', 'admin']);
        $auth = new ApiAuthenticate();

        $this->assertInstanceOf(Admin::class, $auth->user());
        $this->assertSame('admin', $auth->actor());
    }

    public function test_a_session_user_without_a_flarion_actor_is_rejected()
    {
        $this->session->enable();
        $this->session->put('user', $this->createUser()->id);
        Config::set('flarion.actors', null);
        Config::set('flarion.actors', ['admin' => ['model' => Admin::class]]);

        $this->assertFalse((new ApiAuthenticate())->check());
    }

    public function test_the_user_of_one_request_is_not_kept_for_the_next()
    {
        $token = $this->createUser()->createToken('cli')->plainTextToken;
        $auth = new ApiAuthenticate();

        $this->sendRequest($token);
        $this->assertTrue($auth->check());

        $this->sendRequest();
        $this->assertFalse($auth->check());
        $this->assertNull($auth->token());
    }

    public function test_a_user_without_a_token_or_session_has_no_abilities()
    {
        $this->assertFalse($this->createUser()->tokenCan('anything'));
    }
}
