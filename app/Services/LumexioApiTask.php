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
use Native\Mobile\AsyncTask;
use Throwable;

/**
 * Lumexio API calls on NativePHP's background PHP lane, so a screen paints
 * its loading state at once and stays responsive while the network answers
 * (see HandlesApiErrors::fetchApi() / sendApi()).
 *
 * Only arrays cross back to the screen's lane (the result is JSON-encoded),
 * so each API exception travels as an `__api_error` entry and is rebuilt by
 * decode() before the screen handles it like a synchronous call's.
 */
class LumexioApiTask extends AsyncTask
{
    /** The API exceptions a result may carry; anything else arrives as a server error. */
    private const array EXCEPTIONS = [
        AccessDeniedApiException::class,
        NetworkUnavailableApiException::class,
        RateLimitedApiException::class,
        ServerErrorApiException::class,
        ShopLockedApiException::class,
        TwoFactorRequiredApiException::class,
        UnauthenticatedApiException::class,
        ValidationApiException::class,
    ];

    /**
     * `get`: $payload is getMany()'s key => [endpoint, query] map, answered
     * per key. Any other method: $payload is [endpoint, body], answered as
     * one result.
     *
     * @param  array<mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(string $method, array $payload, bool $networkOnly = false): array
    {
        $api = app(LumexioApi::class);

        if ($method === 'get') {
            $results = $networkOnly
                ? $api->fresh(fn () => $api->getMany($payload))
                : $api->getMany($payload);

            return array_map(self::encode(...), $results);
        }

        try {
            return ['result' => $api->{$method}($payload[0], $payload[1] ?? [])];
        } catch (Throwable $e) {
            return ['result' => self::encode($e)];
        }
    }

    /**
     * @param  array<mixed>|Throwable  $result
     * @return array<mixed>
     */
    public static function encode(array|Throwable $result): array
    {
        if (is_array($result)) {
            return $result;
        }

        $known = in_array($result::class, self::EXCEPTIONS, true);

        if (! $known) {
            report($result);
        }

        return ['__api_error' => [
            'class' => $known ? $result::class : ServerErrorApiException::class,
            'message' => $known ? $result->getMessage() : 'Une erreur est survenue. Réessaie plus tard.',
            'errors' => $result instanceof ValidationApiException ? $result->errors : null,
        ]];
    }

    /**
     * @param  array<mixed>  $result
     * @return array<mixed>|Throwable
     */
    public static function decode(array $result): array|Throwable
    {
        $error = $result['__api_error'] ?? null;

        if (! is_array($error)) {
            return $result;
        }

        $class = in_array($error['class'] ?? null, self::EXCEPTIONS, true) ? $error['class'] : ServerErrorApiException::class;
        $message = (string) ($error['message'] ?? '');

        return is_subclass_of($class, ValidationApiException::class) || $class === ValidationApiException::class
            ? new $class($message, $error['errors'] ?? [])
            : new $class($message);
    }
}
