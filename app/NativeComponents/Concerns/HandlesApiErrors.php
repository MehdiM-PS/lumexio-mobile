<?php

namespace App\NativeComponents\Concerns;

use App\Exceptions\Api\AccessDeniedApiException;
use App\Exceptions\Api\NetworkUnavailableApiException;
use App\Exceptions\Api\RateLimitedApiException;
use App\Exceptions\Api\ServerErrorApiException;
use App\Exceptions\Api\ShopLockedApiException;
use App\Exceptions\Api\UnauthenticatedApiException;
use App\Exceptions\Api\ValidationApiException;
use App\Services\LumexioApi;
use App\Services\LumexioApiTask;
use Closure;
use Native\Mobile\Facades\Dialog;

trait HandlesApiErrors
{
    public ?string $lastApiError = null;

    /** While true, fetchApi() answers inline instead of in the background (see fetchInline()). */
    private bool $fetchesInline = false;

    /** While true, fetchApi() leaves the busy flag alone (see fetchSilently()). */
    private bool $fetchesSilently = false;

    /**
     * Every request fetchApi() was asked for while recording (see
     * LoadsFromCache), so the next visit can tell whether it has data to
     * paint before it runs.
     *
     * @var list<array{0: string, 1?: array<string, mixed>}>|null
     */
    private ?array $recordedRequests = null;

    /**
     * Latest request number per busy flag: a background answer that arrives
     * after a newer request on the same flag is dropped, so a slow response
     * for an old filter never overwrites the current one.
     *
     * @var array<string, int>
     */
    private array $apiTickets = [];

    /**
     * Execute an API call and handle common exceptions.
     *
     * Callers are responsible for invoking resetApiError() before the first
     * callApi() call in their action method. This allows actions with multiple
     * sequential API calls to preserve an earlier error if a later call succeeds.
     */
    protected function callApi(Closure $call): mixed
    {
        try {
            return $call();
        } catch (\Throwable $e) {
            $this->handleApiException($e);
        }

        return null;
    }

    /**
     * Several GETs sent concurrently (see LumexioApi::getMany()). Each key
     * gets its response, or null when that request failed — the failure is
     * handled exactly as callApi() would have.
     *
     * @param  array<string, array{0: string, 1?: array<string, mixed>}>  $requests
     * @return array<string, array<mixed>|null>
     */
    protected function callApiMany(array $requests): array
    {
        return $this->resolveApiResults(app(LumexioApi::class)->getMany($requests));
    }

    /**
     * Load data without freezing the screen. GETs the cache can answer are
     * applied at once; otherwise public bool `$busy` turns true (so the view
     * shows its loading state on this very frame), the requests run on the
     * background lane, and `$apply` gets the responses when they land — each
     * key holding its response, or null when that request failed (handled as
     * callApi() would). A key of `$whenDenied` answered 403 (a feature the
     * plan lacks) quietly takes the given value instead.
     *
     * @param  array<string, array{0: string, 1?: array<string, mixed>}>  $requests
     * @param  Closure(array<string, array<mixed>|null>): void  $apply
     * @param  array<string, array<mixed>|null>  $whenDenied
     */
    protected function fetchApi(array $requests, Closure $apply, string $busy = 'loading', array $whenDenied = []): void
    {
        if ($this->recordedRequests !== null) {
            array_push($this->recordedRequests, ...array_values($requests));
        }

        $api = app(LumexioApi::class);
        $cached = $api->cachedMany($requests);

        if ($cached !== null || $this->fetchesInline) {
            $this->apiTickets[$busy] = ($this->apiTickets[$busy] ?? 0) + 1;
            $this->setBusy($busy, false);
            $apply($this->resolveApiResults($cached ?? $api->getMany($requests), $whenDenied));

            return;
        }

        $ticket = $this->apiTickets[$busy] = ($this->apiTickets[$busy] ?? 0) + 1;
        $silent = $this->fetchesSilently;
        $networkOnly = $api->isNetworkOnly();

        if (! $silent) {
            $this->setBusy($busy, true);
        }

        LumexioApiTask::dispatch('get', $requests, $networkOnly)
            ->finished(function (array $encoded) use ($apply, $busy, $ticket, $silent, $networkOnly, $whenDenied): void {
                if (($this->apiTickets[$busy] ?? null) !== $ticket) {
                    return;
                }

                if (! $silent) {
                    $this->setBusy($busy, false);
                }

                // Re-enter the modes of the original call, so a follow-up
                // fetch made by $apply (a next page) behaves the same way.
                $results = $this->resolveApiResults(array_map(LumexioApiTask::decode(...), $encoded), $whenDenied);
                $run = fn () => $networkOnly ? app(LumexioApi::class)->fresh(fn () => $apply($results)) : $apply($results);
                $silent ? $this->fetchSilently($run) : $run();
            })
            ->failed(fn () => $this->backgroundCallFailed($busy, $ticket, $silent));
    }

    /**
     * A POST / PATCH / DELETE on the background lane: public bool `$busy`
     * is true until it answers, then `$then` gets the response body, or null
     * when the call failed (already reported as callApi() would). A second
     * tap while the first call is still running is ignored, so a slow save
     * is never sent twice.
     *
     * @param  Closure(array<mixed>|null): void  $then
     */
    protected function sendApi(string $method, string $endpoint, array $body, Closure $then, string $busy = 'saving', ?Closure $rescue = null): void
    {
        if (property_exists($this, $busy) && $this->{$busy} === true) {
            return;
        }

        $ticket = $this->apiTickets[$busy] = ($this->apiTickets[$busy] ?? 0) + 1;
        $this->setBusy($busy, true);

        LumexioApiTask::dispatch($method, [$endpoint, $body])
            ->finished(function (array $encoded) use ($then, $busy, $ticket, $rescue): void {
                if (($this->apiTickets[$busy] ?? null) !== $ticket) {
                    return;
                }

                $this->setBusy($busy, false);
                $result = LumexioApiTask::decode($encoded['result'] ?? []);

                if ($result instanceof \Throwable) {
                    $result = $rescue !== null && $rescue($result) === true ? null : $this->handleApiException($result);
                }

                $then($result);
            })
            ->failed(fn () => $this->backgroundCallFailed($busy, $ticket, false));
    }

    /**
     * Run $load with its fetchApi() calls answered inline: for mount(), whose
     * wait the #[Lazy] placeholder already covers, and pull-to-refresh, whose
     * native spinner already shows it.
     */
    protected function fetchInline(Closure $load): void
    {
        $was = $this->fetchesInline;
        $this->fetchesInline = true;

        try {
            $load();
        } finally {
            $this->fetchesInline = $was;
        }
    }

    /**
     * Run $load, returning every request its fetchApi() calls asked for.
     *
     * @return list<array{0: string, 1?: array<string, mixed>}>
     */
    protected function recordingRequests(Closure $load): array
    {
        $this->recordedRequests = [];

        try {
            $load();

            return $this->recordedRequests;
        } finally {
            $this->recordedRequests = null;
        }
    }

    /** Run $load with its background fetches showing no loading state (a quiet revalidation). */
    protected function fetchSilently(Closure $load): void
    {
        $was = $this->fetchesSilently;
        $this->fetchesSilently = true;

        try {
            $load();
        } finally {
            $this->fetchesSilently = $was;
        }
    }

    /**
     * @param  array<string, array<mixed>|\Throwable>  $results
     * @param  array<string, array<mixed>|null>  $whenDenied
     * @return array<string, array<mixed>|null>
     */
    private function resolveApiResults(array $results, array $whenDenied = []): array
    {
        $resolved = [];

        foreach ($results as $key => $result) {
            $resolved[$key] = match (true) {
                ! $result instanceof \Throwable => $result,
                $result instanceof AccessDeniedApiException && array_key_exists($key, $whenDenied) => $whenDenied[$key],
                default => $this->handleApiException($result),
            };
        }

        return $resolved;
    }

    /** The background lane never answered (not started, crashed or timed out). */
    private function backgroundCallFailed(string $busy, int $ticket, bool $silent): void
    {
        if (($this->apiTickets[$busy] ?? null) !== $ticket) {
            return;
        }

        if (! $silent) {
            $this->setBusy($busy, false);
            $this->lastApiError = 'Connexion indisponible. Vérifie ta connexion et réessaie.';
        }
    }

    private function setBusy(string $busy, bool $value): void
    {
        if (property_exists($this, $busy)) {
            $this->{$busy} = $value;
        }
    }

    /** Report a failed API call on the screen (or send to login); always null. */
    protected function handleApiException(\Throwable $e): null
    {
        try {
            throw $e;
        } catch (UnauthenticatedApiException) {
            $this->replace('/login');
        } catch (ValidationApiException $e) {
            $this->lastApiError = collect($e->errors)->flatten()->first() ?? $e->getMessage();
        } catch (AccessDeniedApiException $e) {
            $this->lastApiError = $e->getMessage();
            Dialog::toast($e->getMessage());
        } catch (ShopLockedApiException $e) {
            $this->lastApiError = $e->getMessage();
        } catch (RateLimitedApiException $e) {
            $this->lastApiError = $e->getMessage();
            Dialog::toast($e->getMessage());
        } catch (NetworkUnavailableApiException $e) {
            $this->lastApiError = $e->getMessage();
        } catch (ServerErrorApiException $e) {
            $this->lastApiError = $e->getMessage();
        }

        return null;
    }

    protected function resetApiError(): void
    {
        $this->lastApiError = null;
    }

    /**
     * Force the next callApi() calls in this action to hit the network
     * instead of a short-lived cached response. Call at the top of an action
     * bound to an explicit user-initiated refresh (e.g. pull-to-refresh) —
     * mount()-triggered loads should stay cached.
     */
    protected function bustApiCache(): void
    {
        app(LumexioApi::class)->bustCache();
    }
}
