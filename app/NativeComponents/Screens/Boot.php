<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\AuthService;
use Illuminate\View\View;
use Native\Mobile\Attributes\Poll;
use Native\Mobile\Edge\NativeComponent;

class Boot extends NativeComponent
{
    use HandlesApiErrors;

    /** Loading lines the splash cycles through while the session is checked. */
    public const PHRASES = [
        'On consulte la boule de cristal…',
        'On repère vos prochains best-sellers…',
        'On traque les ruptures avant qu’elles arrivent…',
        'On réveille vos clients endormis…',
        'Les prévisions s’échauffent…',
        'Petit café serré pour l’IA…',
    ];

    public int $phraseIndex = 0;

    public function mount(): void
    {
        $this->attemptBoot();
    }

    #[Poll(2000)]
    public function nextPhrase(): void
    {
        $this->phraseIndex = ($this->phraseIndex + 1) % count(self::PHRASES);
    }

    public function retry(): void
    {
        $this->attemptBoot();
    }

    private function attemptBoot(): void
    {
        $this->resetApiError();

        $state = LocalState::current();

        if (blank($state->token)) {
            $this->replace('/login');

            return;
        }

        $user = $this->callApi(fn () => app(AuthService::class)->me());

        if ($user === null) {
            // callApi() already replaced to /login on an UnauthenticatedApiException.
            // Otherwise $lastApiError is now set (network/server failure) and the
            // view shows a retry action instead of navigating.
            return;
        }

        $this->replace('/shops/select');
    }

    public function render(): View
    {
        return view('native.boot');
    }
}
