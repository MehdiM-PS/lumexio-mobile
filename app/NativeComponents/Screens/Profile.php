<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * Compte: name/email (the current password is only required to change the
 * email, which then waits for confirmation). No appearance picker: the app
 * always follows the system appearance (see MISSING_API_ENDPOINTS.md).
 */
class Profile extends NativeComponent
{
    use HandlesApiErrors;

    public string $nameInput = '';

    public string $emailInput = '';

    public string $currentPasswordInput = '';

    public ?string $pendingEmail = null;

    public bool $saving = false;

    public bool $saved = false;

    public function mount(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/auth/me'));

        $this->fill($data['user'] ?? []);
    }

    private function fill(array $user): void
    {
        $this->nameInput = $user['name'] ?? $this->nameInput;
        $this->emailInput = $user['email'] ?? $this->emailInput;
        $this->pendingEmail = $user['pending_email'] ?? null;
    }

    public function save(): void
    {
        $this->resetApiError();
        $this->saving = true;

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch('/auth/profile', array_filter([
            'name' => $this->nameInput,
            'email' => $this->emailInput,
            'current_password' => $this->currentPasswordInput ?: null,
        ])));

        if ($data !== null) {
            $this->fill($data['user'] ?? []);
            $this->currentPasswordInput = '';
            $this->saved = true;
        }

        $this->saving = false;
    }

    public function updatedNameInput(): void
    {
        $this->saved = false;
    }

    public function updatedEmailInput(): void
    {
        $this->saved = false;
    }

    public function cancelPendingEmail(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->delete('/auth/profile/pending-email'));

        if ($data !== null) {
            $this->pendingEmail = null;
        }
    }

    public function goSecurity(): void
    {
        $this->navigate('/profile/security');
    }

    public function accountInitialsFor(string $name): string
    {
        $parts = array_filter(explode(' ', trim($name)));

        return mb_strtoupper(collect($parts)->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''));
    }

    public function render(): View
    {
        return view('native.profile');
    }
}
