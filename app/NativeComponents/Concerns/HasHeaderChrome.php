<?php

namespace App\NativeComponents\Concerns;

use App\Models\LocalState;
use App\Services\AuthService;
use Native\Mobile\Edge\Transition;

/**
 * Shared tab-bar header behavior — the shop-switcher and account bottom
 * sheets, their supporting data, and the header's navigation actions.
 * Mixed into every screen under `TabsLayout` so the shared
 * `native/partials/tab-nav-bar.blade.php` toolbar can dispatch its `@tap`
 * callbacks against whichever screen is currently rendered, and so every screen's account-sheet partial
 * has the same name/email/initials without each screen redefining it.
 *
 * Requires the host screen to also `use HandlesApiErrors` (for
 * `fetchApi()`/`resetApiError()`), matching every existing screen in
 * this app. Host screens call `$this->loadCurrentUser()` from their own
 * `refresh()`/`mount()` — this trait doesn't call it automatically,
 * since some screens fetch it as part of a larger batched refresh.
 */
trait HasHeaderChrome
{
    public bool $shopSheetOpen = false;

    public bool $accountSheetOpen = false;

    public array $switcherShops = [];

    public ?array $currentUser = null;

    /** Plan name shown on the account sheet, from GET /billing (loaded when the sheet opens). */
    public ?string $accountPlan = null;

    /** The shop switcher's list is being fetched. */
    public bool $loadingSwitcherShops = false;

    public function openShopSwitcher(): void
    {
        $this->shopSheetOpen = true;
        $this->accountSheetOpen = false;
        $this->loadSwitcherShops();
    }

    public function closeShopSwitcher(): void
    {
        $this->shopSheetOpen = false;
    }

    public function openAccountSheet(): void
    {
        $this->accountSheetOpen = true;
        $this->shopSheetOpen = false;

        if ($this->accountPlan === null && filled($this->currentShopId())) {
            $this->fetchApi(['billing' => ['/billing']], function (array $r): void {
                $this->accountPlan = $r['billing']['plan']['name'] ?? null;
            }, 'loadingAccountPlan');
        }
    }

    public function closeAccountSheet(): void
    {
        $this->accountSheetOpen = false;
    }

    public function goAlerts(): void
    {
        $this->closeAccountSheet();
        $this->navigate('/alerts');
    }

    public function goProfile(): void
    {
        $this->closeAccountSheet();
        $this->navigate('/profile');
    }

    public function goSecurity(): void
    {
        $this->closeAccountSheet();
        $this->navigate('/profile/security');
    }

    public function goSubscription(): void
    {
        $this->closeAccountSheet();
        $this->navigate('/subscription');
    }

    /**
     * Switches the active shop and force-remounts on `/dashboard`.
     * `NativeComponent` has no "current route" accessor to generalize
     * this to "stay on whichever of the 5 tabs the sheet was opened
     * from" — matches `SelectShop::select()`'s existing behavior.
     */
    public function selectShop(string $shopId): void
    {
        $state = LocalState::current();
        $shop = collect($this->switcherShops)->firstWhere('id', $shopId);

        // Falls back to the previously-cached name and currency rather than
        // blanking the header when the shop can't be resolved.
        $state->rememberShop($shop ?? ['id' => $shopId]);

        $this->closeShopSwitcher();
        $this->replace('/dashboard')->transition(Transition::Fade);
    }

    public function currentShopId(): ?string
    {
        return LocalState::current()->shop_id;
    }

    /** The header's avatar: GET /auth/me, from the cache or the background lane. */
    public function loadCurrentUser(): void
    {
        $this->fetchApi(['me' => ['/auth/me']], function (array $r): void {
            $this->currentUser = $r['me']['user'] ?? $this->currentUser;
        }, 'loadingCurrentUser');
    }

    public function accountName(): string
    {
        return $this->currentUser['name'] ?? '';
    }

    public function accountEmail(): string
    {
        return $this->currentUser['email'] ?? '';
    }

    public function accountInitials(): string
    {
        $parts = array_filter(explode(' ', trim($this->accountName())));

        return mb_strtoupper(collect($parts)->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''));
    }

    public function logout(): void
    {
        app(AuthService::class)->logout();
        $this->replace('/login');
    }

    private function loadSwitcherShops(): void
    {
        $this->resetApiError();

        $this->fetchApi(['shops' => ['/shops']], function (array $r): void {
            $this->switcherShops = $r['shops']['shops'] ?? [];
        }, 'loadingSwitcherShops');
    }
}
