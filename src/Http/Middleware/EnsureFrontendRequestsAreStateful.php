<?php

namespace Doppar\Flarion\Http\Middleware;

use Phaseolies\Session\Contracts\StatefulSession;
use Phaseolies\Middleware\CsrfTokenMiddleware;
use Phaseolies\Middleware\Contracts\Middleware;
use Phaseolies\Http\Response;
use Phaseolies\Http\Request;
use Closure;

class EnsureFrontendRequestsAreStateful implements Middleware
{
    /**
     * The ports a browser leaves out of an origin.
     *
     * @var array<string, int>
     */
    protected const DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    /**
     * Create a new middleware instance.
     *
     * @param CsrfTokenMiddleware $csrf
     * @return void
     */
    public function __construct(protected CsrfTokenMiddleware $csrf) {}

    /**
     * Give requests of the first-party frontend a session protected against CSRF.
     *
     * @param Request $request
     * @param \Closure(\Phaseolies\Http\Request): \Phaseolies\Http\Response $next
     * @return Response
     * @throws \RuntimeException
     */
    public function __invoke(Request $request, Closure $next): Response
    {
        if ($this->usesBearerToken($request) || !$this->isFromFrontend($request)) {
            return $next($request);
        }

        $session = $request->session();

        if (!$session instanceof StatefulSession) {
            throw new \RuntimeException(
                'Flarion SPA authentication needs a doppar/framework version whose session implements ' . StatefulSession::class . '.'
            );
        }

        $session->enable();

        return ($this->csrf)($request, $next);
    }

    /**
     * Determine if the request authenticates with a bearer token.
     *
     * @param Request $request
     * @return bool
     */
    protected function usesBearerToken(Request $request): bool
    {
        return in_array('header', (array) config('flarion.token_sources', ['header']), true)
            && !empty($request->bearerToken());
    }

    /**
     * Determine if the request was sent by the first-party frontend.
     *
     * @param Request $request
     * @return bool
     */
    protected function isFromFrontend(Request $request): bool
    {
        $source = $request->headers->get('Origin') ?: $request->headers->get('Referer');
        $domain = $this->domainOf((string) $source);

        if ($domain === null) {
            return false;
        }

        if ($domain === $this->domainOf($request->getScheme() . '://' . $request->headers->get('Host'))) {
            return true;
        }

        foreach ((array) config('flarion.stateful', []) as $pattern) {
            if ($this->matches((string) $pattern, $domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the lowercase host of a URL, with its port unless it is the default one.
     *
     * @param string $url
     * @return string|null
     */
    protected function domainOf(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');

        if (!isset($parts['host'], self::DEFAULT_PORTS[$scheme])) {
            return null;
        }

        $port = $parts['port'] ?? self::DEFAULT_PORTS[$scheme];
        $suffix = $port === self::DEFAULT_PORTS[$scheme] ? '' : ':' . $port;

        return strtolower($parts['host']) . $suffix;
    }

    /**
     * Determine if a configured domain covers the given one.
     *
     * @param string $pattern
     * @param string $domain
     * @return bool
     */
    protected function matches(string $pattern, string $domain): bool
    {
        $pattern = trim($pattern);
        $pattern = str_contains($pattern, '://')
            ? (string) preg_replace('#^[^/]*//([^/]*).*$#', '$1', $pattern)
            : rtrim($pattern, '/');

        if ($pattern === '') {
            return false;
        }

        // "*" never crosses the colon, so "*.example.com" does not open up every port.
        $regex = str_replace('\*', '[^:]+', preg_quote($pattern, '#'));

        return preg_match('#^' . $regex . '\z#i', $domain) === 1;
    }
}
