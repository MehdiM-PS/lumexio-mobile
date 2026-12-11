<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * Compte: first name, last name and email (the current password is only required to change the
 * email, which then waits for confirmation). No appearance picker: the app
 * always follows the system appearance (see MISSING_API_ENDPOINTS.md).
 */
class Profile extends NativeComponent
{
    use HandlesApiErrors;

    public string $firstNameInput = '';

    public string $lastNameInput = '';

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
        if (array_key_exists('first_name', $user)) {
            $this->firstNameInput = (string) $user['first_name'];
            $this->lastNameInput = (string) ($user['last_name'] ?? '');
        } elseif (isset($user['name'])) {
            [$this->firstNameInput, $this->lastNameInput] = array_pad(explode(' ', trim($user['name']), 2), 2, '');
        }

        $this->emailInput = $user['email'] ?? $this->emailInput;
        $this->pendingEmail = $user['pending_email'] ?? null;
    }

    public function save(): void
    {
        $this->resetApiError();
        $this->saving = true;

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch('/auth/profile', array_filter([
            'first_name' => trim($this->firstNameInput),
            'last_name' => trim($this->lastNameInput),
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

    public function updatedFirstNameInput(): void
    {
        $this->saved = false;
    }

    public function updatedLastNameInput(): void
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

    public function accountInitials(): string
    {
        return mb_strtoupper(mb_substr(trim($this->firstNameInput), 0, 1).mb_substr(trim($this->lastNameInput), 0, 1));
    }

    public function render(): View
    {
        return view('native.profile');
    }
}
