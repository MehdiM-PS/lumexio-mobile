<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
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

    /** The session check is running in the background. */
    public bool $booting = false;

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

        // The splash stays animated while /auth/me answers in the background.
        $this->fetchApi(['me' => ['/auth/me']], function (array $r): void {
            if ($r['me'] === null) {
                // An UnauthenticatedApiException already replaced to /login.
                // Otherwise $lastApiError is set (network/server failure) and
                // the view shows a retry action instead of navigating.
                return;
            }

            if (! isset($r['me']['user'])) {
                $this->lastApiError = 'Une erreur est survenue. Réessaie plus tard.';

                return;
            }

            $this->replace('/shops/select');
        }, 'booting');
    }

    public function render(): View
    {
        return view('native.boot');
    }
}
