<?php

namespace Doppar\Flarion\Tests\Unit\Http\Middleware;

use Closure;
use Doppar\Flarion\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Doppar\Flarion\Tests\Support\MockContainer;
use Phaseolies\Config\Config;
use Phaseolies\DI\Container;
use Phaseolies\Http\Request;
use Phaseolies\Http\Response;
use Phaseolies\Middleware\CsrfTokenMiddleware;
use Phaseolies\Session\Stores\ArrayStore;
use Phaseolies\Support\Session;
use Phaseolies\Support\StringService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EnsureFrontendRequestsAreStatefulTest extends TestCase
{
    private CsrfTokenMiddleware $csrf;

    protected function setUp(): void
    {
        $container = new MockContainer();
        Container::setInstance($container);
        $container->singleton('str', StringService::class);

        Config::set('flarion.token_sources', null);
        Config::set('flarion.token_sources', ['header']);
        Config::set('flarion.stateful', ['localhost:5173', '*.example.com', 'https://spa.test/']);

        $this->csrf = new class extends CsrfTokenMiddleware {
            public int $calls = 0;

            public function __invoke(Request $request, Closure $next): Response
            {
                $this->calls++;

                return $next($request);
            }
        };
    }

    protected function tearDown(): void
    {
        Container::forgetInstance();
    }

    private function isStateful(array $headers): bool
    {
        $request = new Request();
        $request->session = new Session(new ArrayStore(), ['lottery' => [0, 100]]);

        foreach ($headers + ['Host' => 'api.test'] as $name => $value) {
            $request->headers->set($name, $value);
        }

        $before = $this->csrf->calls;
        $response = (new EnsureFrontendRequestsAreStateful($this->csrf))($request, fn () => new Response('ok'));

        $this->assertSame('ok', $response->getBody());

        $stateful = $request->session->isStateful();
        $this->assertSame($stateful ? 1 : 0, $this->csrf->calls - $before, 'CSRF must run exactly when the session is on.');

        return $stateful;
    }

    public static function origins(): array
    {
        return [
            'same host' => ['http://api.test', true],
            'same host over https' => ['https://api.test', true],
            'same host, other port' => ['http://api.test:8080', false],
            'listed with a port' => ['http://localhost:5173', true],
            'listed host, other port' => ['http://localhost:3000', false],
            'wildcard' => ['https://app.example.com', true],
            'wildcard, upper case' => ['https://APP.Example.com', true],
            'wildcard does not cover ports' => ['https://app.example.com:8443', false],
            'wildcard does not cover the bare domain' => ['https://example.com', false],
            'listed with a scheme' => ['https://spa.test', true],
            'default port written out' => ['https://spa.test:443', true],
            'suffix lookalike' => ['https://spa.test.evil.com', false],
            'prefix lookalike' => ['https://evilspa.test', false],
            'user info trick' => ['https://spa.test@evil.com', false],
            'dot is not a wildcard' => ['https://appXexample.com', false],
            'opaque origin' => ['null', false],
            'other scheme' => ['ftp://spa.test', false],
            'other site' => ['https://evil.com', false],
        ];
    }

    #[DataProvider('origins')]
    public function test_only_trusted_origins_get_a_session(string $origin, bool $expected)
    {
        $this->assertSame($expected, $this->isStateful(['Origin' => $origin]));
    }

    public function test_the_referer_is_used_when_there_is_no_origin()
    {
        $this->assertTrue($this->isStateful(['Referer' => 'https://spa.test/dashboard?x=1']));
        $this->assertFalse($this->isStateful(['Referer' => 'https://evil.com/?https://spa.test']));
        $this->assertFalse($this->isStateful(['Origin' => 'https://evil.com', 'Referer' => 'https://spa.test/']));
    }

    public function test_a_request_without_origin_and_referer_stays_stateless()
    {
        $this->assertFalse($this->isStateful([]));
    }

    public function test_a_bearer_token_keeps_the_request_stateless()
    {
        $headers = ['Origin' => 'https://spa.test', 'Authorization' => 'Bearer abc'];

        $this->assertFalse($this->isStateful($headers));

        Config::set('flarion.token_sources', ['cookie']);

        $this->assertTrue($this->isStateful($headers));
    }
}
