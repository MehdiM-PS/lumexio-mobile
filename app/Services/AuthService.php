<?php

namespace App\Services;

use App\Exceptions\Api\ServerErrorApiException;
use App\Models\LocalState;

class AuthService
{
    public function __construct(private LumexioApi $api) {}

    /**
     * Signs in; an account with two-factor authentication answers TwoFactorRequiredApiException
     * until the same credentials come back with $code (authenticator) or $recoveryCode.
     */
    public function login(string $email, string $password, string $deviceName, ?string $code = null, ?string $recoveryCode = null): array
    {
        return $this->startSession($this->api->post('/auth/login', self::loginBody($email, $password, $deviceName, $code, $recoveryCode)));
    }

    /** @return array<string, string> */
    public static function loginBody(string $email, string $password, string $deviceName, ?string $code = null, ?string $recoveryCode = null): array
    {
        return array_filter([
            'email' => $email,
            'password' => $password,
            'device_name' => $deviceName,
            'code' => $code,
            'recovery_code' => $recoveryCode,
        ], fn (?string $value): bool => filled($value));
    }

    /**
     * Keeps the token of a POST /auth/login answer and returns its user.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function startSession(array $data): array
    {
        $token = $data['token'] ?? throw new ServerErrorApiException('Une erreur est survenue. Réessaie plus tard.');
        $user = $data['user'] ?? throw new ServerErrorApiException('Une erreur est survenue. Réessaie plus tard.');

        LocalState::current()->update(['token' => $token]);

        return $user;
    }

    public function me(): array
    {
        $data = $this->api->get('/auth/me');

        return $data['user'] ?? throw new ServerErrorApiException('Une erreur est survenue. Réessaie plus tard.');
    }

    public function logout(): void
    {
        try {
            $this->api->post('/auth/logout');
        } catch (\Throwable) {
            // Best-effort remote revoke — the local session is cleared regardless.
        } finally {
            app(PushNotificationService::class)->unregister();
            LocalState::current()->clearToken();
        }
    }

    public function hasToken(): bool
    {
        return filled(LocalState::current()->token);
    }
}
