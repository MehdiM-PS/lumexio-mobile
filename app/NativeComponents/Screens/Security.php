<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Sécurité: change the password (PATCH /auth/password).
 */
class Security extends NativeComponent
{
    use HandlesApiErrors;

    public string $currentPasswordInput = '';

    public string $newPasswordInput = '';

    public string $newPasswordConfirmationInput = '';

    public bool $savingPassword = false;

    public function changePassword(): void
    {
        $this->resetApiError();
        $this->savingPassword = true;

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch('/auth/password', [
            'current_password' => $this->currentPasswordInput,
            'password' => $this->newPasswordInput,
            'password_confirmation' => $this->newPasswordConfirmationInput,
        ]));

        if ($data !== null) {
            $this->currentPasswordInput = '';
            $this->newPasswordInput = '';
            $this->newPasswordConfirmationInput = '';
            Dialog::toast('Mot de passe mis à jour');
        }

        $this->savingPassword = false;
    }

    public function render(): View
    {
        return view('native.security');
    }
}
