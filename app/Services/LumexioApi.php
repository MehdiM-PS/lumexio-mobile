<?php

namespace App\Services;

use App\Exceptions\Api\AccessDeniedApiException;
use App\Exceptions\Api\NetworkUnavailableApiException;
use App\Exceptions\Api\RateLimitedApiException;
use App\Exceptions\Api\ServerErrorApiException;
use App\Exceptions\Api\ShopLockedApiException;
use App\Exceptions\Api\TwoFactorRequiredApiException;
use App\Exceptions\Api\UnauthenticatedApiException;
use App\Exceptions\Api\ValidationApiException;
use App\Models\LocalState;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LumexioApi
{
    private const string CACHE_PREFIX = 'lumexio_api';

    /** Inside staleWhileRevalidate(): expired-but-kept responses may be served. */
    private bool $staleAllowed = false;

    /** Set when a stale response was served during staleWhileRevalidate(). */
    private bool $servedStale = false;

    /** Inside fresh(): skip cached reads (responses are still cached). */
    private bool $networkOnly = false;

    public function get(string $endpoint, array $query = []): array
    {
        $result = $this->getMany(['only' => [$endpoint, $query]])['only'];

        return is_array($result) ? $result : throw $result;
    }

    /**
     * Several GETs at once: cached responses are answered locally and every
     * miss is sent in ONE concurrent batch, so a screen waits for its slowest
     * request instead of the sum of all of them.
     *
     * Failures don't abort the batch — each failed key holds the API
     * exception it would have thrown, for the caller to handle per request.
     *
     * @param  array<string, array{0: string, 1?: array<string, mixed>}>  $requests  key => [endpoint, query]
     * @return array<string, array<mixed>|\Throwable>
     */
    public function getMany(array $requests): array
    {
        $results = [];
        $misses = [];

        foreach ($requests as $key => $request) {
            $endpoint = $request[0];
            $query = $this->withShop($request[1] ?? []);
            $hit = $this->cached($endpoint, $query);

            if ($hit !== null) {
                $this->servedStale = $this->servedStale || $hit['stale'];
                $results[$key] = $hit['data'];

                continue;
            }

            $misses[$key] = [$endpoint, $query];
        }

        if ($misses === []) {
            return $results;
        }

        $responses = count($misses) === 1
            ? [array_key_first($misses) => $this->attempt(fn () => $this->request()->get(...reset($misses)))]
            : Http::pool(fn (Pool $pool) => collect($misses)
                ->map(fn (array $request, string $key) => $this->configure($pool->as($key))->get(...$request))
                ->all());

        foreach ($misses as $key => [$endpoint, $query]) {
            try {
                $data = $this->toResult($responses[$key] ?? null, 'get');
                Cache::put($this->cacheKey($endpoint, $query), ['at' => now()->timestamp, 'data' => $data], config('lumexio.stale_ttl'));
                $results[$key] = $data;
            } catch (\Throwable $e) {
                $results[$key] = $e;
            }
        }

        return $results;
    }

    /**
     * Every response answered from the cache alone, or null as soon as one of
     * them would need the network — so a screen can apply data it already has
     * without a round trip, and only waits (in the background) for a miss.
     * Honours the same modes as getMany(): nothing inside fresh(), expired
     * responses inside staleWhileRevalidate().
     *
     * @param  array<string, array{0: string, 1?: array<string, mixed>}>  $requests  key => [endpoint, query]
     * @return array<string, array<mixed>>|null
     */
    public function cachedMany(array $requests): ?array
    {
        $hits = [];

        foreach ($requests as $key => $request) {
            $hit = $this->cached($request[0], $this->withShop($request[1] ?? []));

            if ($hit === null) {
                return null;
            }

            $hits[$key] = $hit;
        }

        foreach ($hits as $hit) {
            $this->servedStale = $this->servedStale || $hit['stale'];
        }

        return array_map(fn (array $hit) => $hit['data'], $hits);
    }

    /**
     * Whether every request has a cached response, expired ones included —
     * the data a screen would paint at once in staleWhileRevalidate().
     *
     * @param  array<array-key, array{0: string, 1?: array<string, mixed>}>  $requests
     */
    public function hasCached(array $requests): bool
    {
        [$staleAllowed, $servedStale] = [$this->staleAllowed, $this->servedStale];
        $this->staleAllowed = true;

        try {
            return $this->cachedMany($requests) !== null;
        } finally {
            [$this->staleAllowed, $this->servedStale] = [$staleAllowed, $servedStale];
        }
    }

    /** Whether reads skip the cache right now (inside fresh()). */
    public function isNetworkOnly(): bool
    {
        return $this->networkOnly;
    }

    /**
     * The cached response for this request under the current mode, flagged
     * stale when it outlived the TTL and was only let through by
     * staleWhileRevalidate().
     *
     * @return array{data: array<mixed>, stale: bool}|null
     */
    private function cached(string $endpoint, array $query): ?array
    {
        if ($this->networkOnly) {
            return null;
        }

        $entry = Cache::get($this->cacheKey($endpoint, $query));

        if (! is_array($entry) || ! isset($entry['at'], $entry['data'])) {
            return null;
        }

        if (now()->timestamp - $entry['at'] < config('lumexio.cache_ttl')) {
            return ['data' => $entry['data'], 'stale' => false];
        }

        return $this->staleAllowed ? ['data' => $entry['data'], 'stale' => true] : null;
    }

    /**
     * Run $load letting expired cached responses through, so a screen paints
     * its last-known data instantly. Returns whether anything stale was
     * served — the caller then revalidates with fresh().
     */
    public function staleWhileRevalidate(Closure $load): bool
    {
        [$this->staleAllowed, $this->servedStale] = [true, false];

        try {
            $load();

            return $this->servedStale;
        } finally {
            $this->staleAllowed = false;
        }
    }

    /** Run $load against the network, ignoring (but refilling) the cache; returns what $load returns. */
    public function fresh(Closure $load): mixed
    {
        $wasNetworkOnly = $this->networkOnly;
        $this->networkOnly = true;

        try {
            return $load();
        } finally {
            $this->networkOnly = $wasNetworkOnly;
        }
    }

    private function withShop(array $query): array
    {
        $shopId = LocalState::current()->shop_id;

        if ($shopId && ! array_key_exists('shop_id', $query)) {
            $query['shop_id'] = $shopId;
        }

        return $query;
    }

    /**
     * Invalidate every cached GET response. Called automatically before any
     * mutating request (see send()); exposed publicly so callers can force a
     * full refresh (e.g. pull-to-refresh) without waiting out the TTL.
     *
     * Bumps a generation number baked into every cache key rather than
     * Cache::flush(): NativePHP's own NativeCallbacks registry durably stores
     * pending native-callback closures (camera pickers, OAuth flows, ...) in
     * this same default cache store, so a blanket flush on every mutation
     * risks wiping one of those mid-flight. The trade-off is that GET
     * responses from a previous generation become unreachable but aren't
     * physically deleted until their TTL naturally expires — on-device rows
     * accumulate slowly over a long session rather than being freed
     * immediately, which is judged an acceptable cost given the 15s TTL.
     */
    public function bustCache(): void
    {
        if (! Cache::add(self::CACHE_PREFIX.':generation', 1)) {
            Cache::increment(self::CACHE_PREFIX.':generation');
        }
    }

    private function cacheKey(string $endpoint, array $query): string
    {
        $generation = Cache::get(self::CACHE_PREFIX.':generation', 0);

        return self::CACHE_PREFIX.":{$generation}:{$endpoint}:".md5(serialize($query));
    }

    public function post(string $endpoint, array $body = []): array
    {
        return $this->send('post', $endpoint, $body);
    }

    public function patch(string $endpoint, array $body = []): array
    {
        return $this->send('patch', $endpoint, $body);
    }

    public function delete(string $endpoint, array $params = []): array
    {
        return $this->send('delete', $endpoint, $params);
    }

    private function send(string $method, string $endpoint, array $params): array
    {
        if ($method !== 'get') {
            $this->bustCache();
        }

        return $this->toResult($this->attempt(fn () => $this->request()->{$method}($endpoint, $params)), $method);
    }

    private function request(): PendingRequest
    {
        return $this->configure(Http::createPendingRequest());
    }

    /** Shared request setup, for single calls and for each request of a pool. */
    private function configure(PendingRequest $request): PendingRequest
    {
        $token = LocalState::current()->token;

        // Server redirects non-JSON-accepting unauthenticated requests to an HTML login page instead of returning 401.
        $request = $request->baseUrl(config('lumexio.api_url'))
            ->acceptJson()
            ->withHeaders(['Accept-Language' => 'fr'])
            ->timeout(config('lumexio.timeout'));

        return $token ? $request->withToken($token) : $request;
    }

    private function attempt(Closure $send): Response|ConnectionException
    {
        try {
            return $send();
        } catch (ConnectionException $e) {
            return $e;
        }
    }

    /** Turn a response (or a pooled transport failure) into data or an API exception. */
    private function toResult(mixed $response, string $method): array
    {
        if (! $response instanceof Response) {
            throw new NetworkUnavailableApiException('Connexion indisponible. Vérifie ta connexion et réessaie.');
        }

        return match (true) {
            // A mutation may answer 204 No Content; a read never should.
            $method !== 'get' && $response->successful() && trim($response->body()) === '' => [],
            $response->successful() => is_array($body = $response->json())
                ? $body
                : throw new ServerErrorApiException('Une erreur est survenue. Réessaie plus tard.'),
            $response->status() === 401 => throw tap(
                new UnauthenticatedApiException('Session expirée.'),
                fn () => LocalState::current()->clearToken()
            ),
            $response->status() === 402 => throw new ShopLockedApiException(
                $this->messageOrDefault($response, "L'accès à cette boutique est suspendu : activez un abonnement pour continuer.")
            ),
            $response->status() === 403 => throw new AccessDeniedApiException(
                $this->messageOrDefault($response, "Vous n'avez pas accès à cette page pour cette boutique.")
            ),
            $response->status() === 422 && $response->json('two_factor_required') === true => throw new TwoFactorRequiredApiException(
                $this->messageOrDefault($response, 'Un code de vérification en deux étapes est requis.'),
                $response->json('errors') ?? []
            ),
            $response->status() === 422 => throw new ValidationApiException(
                $this->messageOrDefault($response, 'Erreur de validation.'),
                $response->json('errors') ?? []
            ),
            $response->status() === 429 => throw new RateLimitedApiException(
                $this->messageOrDefault($response, 'Trop de requêtes, réessaie dans un instant.')
            ),
            default => throw new ServerErrorApiException(
                $this->messageOrDefault($response, 'Une erreur est survenue. Réessaie plus tard.')
            ),
        };
    }

    /**
     * Read the `message` field from an error response body, falling back to
     * $default when it is missing OR present but not a string (the API
     * contract expects a string, but a malformed/unexpected body should
     * degrade gracefully instead of interpolating a non-scalar value into
     * an exception message).
     */
    private function messageOrDefault(Response $response, string $default): string
    {
        $message = $response->json('message');

        return is_string($message) ? $message : $default;
    }
}
