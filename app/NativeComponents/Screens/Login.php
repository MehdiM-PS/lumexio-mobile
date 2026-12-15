<?php

namespace App\NativeComponents\Screens;

use App\Exceptions\Api\TwoFactorRequiredApiException;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\AuthService;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class Login extends NativeComponent
{
    use HandlesApiErrors;

    public string $email = '';

    public string $password = '';

    public bool $loading = false;

    /** Set once the API asked for a two-factor code: the form then shows the code field. */
    public bool $twoFactorRequired = false;

    /** Whether the code field takes a recovery code instead of the authenticator code. */
    public bool $useRecoveryCode = false;

    public string $twoFactorCode = '';

    public function submit(): void
    {
        $this->resetApiError();

        $code = $this->twoFactorRequired && ! $this->useRecoveryCode ? $this->twoFactorCode : null;
        $recoveryCode = $this->twoFactorRequired && $this->useRecoveryCode ? $this->twoFactorCode : null;

        $this->sendApi('post', '/auth/login', AuthService::loginBody($this->email, $this->password, 'Lumexio iOS', $code, $recoveryCode), function (?array $data): void {
            if ($data !== null && $this->callApi(fn () => app(AuthService::class)->startSession($data)) !== null) {
                $this->replace('/shops/select');
            }
        }, 'loading', function (\Throwable $e): bool {
            if (! $e instanceof TwoFactorRequiredApiException) {
                return false;
            }

            $this->twoFactorRequired = true;

            return true;
        });
    }

    public function toggleRecoveryCode(): void
    {
        $this->useRecoveryCode = ! $this->useRecoveryCode;
        $this->twoFactorCode = '';
    }

    public function logoUrl(): string
    {
        return rtrim(config('lumexio.asset_url'), '/').'/images/lumexio-logo.png';
    }

    public function render(): View
    {
        return view('native.login');
    }
}
