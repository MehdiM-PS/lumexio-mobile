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
use Closure;
use Native\Mobile\Facades\Dialog;

trait HandlesApiErrors
{
    public ?string $lastApiError = null;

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
        return array_map(function (array|\Throwable $result) {
            if ($result instanceof \Throwable) {
                $this->handleApiException($result);

                return null;
            }

            return $result;
        }, app(LumexioApi::class)->getMany($requests));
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
