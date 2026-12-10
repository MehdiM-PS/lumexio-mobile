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
        $this->loading = true;
        $this->resetApiError();

        $code = $this->twoFactorRequired && ! $this->useRecoveryCode ? $this->twoFactorCode : null;
        $recoveryCode = $this->twoFactorRequired && $this->useRecoveryCode ? $this->twoFactorCode : null;

        $user = $this->callApi(function () use ($code, $recoveryCode): ?array {
            try {
                return app(AuthService::class)->login($this->email, $this->password, 'Lumexio iOS', $code, $recoveryCode);
            } catch (TwoFactorRequiredApiException) {
                $this->twoFactorRequired = true;

                return null;
            }
        });

        $this->loading = false;

        if ($user !== null) {
            $this->replace('/shops/select');
        }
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
