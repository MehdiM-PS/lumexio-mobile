<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class SelectShop extends NativeComponent
{
    use HandlesApiErrors;

    public array $shops = [];

    public ?string $firstName = null;

    /** The shops are being fetched in the background. */
    public bool $loading = false;

    public function mount(): void
    {
        $this->fetchShops();
    }

    /** Explicit user action after a failed/empty fetch; always bypasses the short-lived GET cache. */
    public function retry(): void
    {
        $this->bustApiCache();
        $this->fetchShops();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function refresh(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->fetchShops());
    }

    private function fetchShops(): void
    {
        $this->resetApiError();

        $this->fetchApi(['shops' => ['/shops']], function (array $r): void {
            $this->shops = $r['shops']['shops'] ?? [];

            $currentShopId = LocalState::current()->shop_id;

            if (filled($currentShopId) && collect($this->shops)->contains('id', $currentShopId)) {
                $this->select($currentShopId);

                return;
            }

            if (count($this->shops) === 1) {
                $this->select($this->shops[0]['id']);

                return;
            }

            // Only greet when the picker actually shows.
            if ($this->firstName === null) {
                $this->fetchApi(['me' => ['/auth/me']], function (array $r): void {
                    $name = $r['me']['user']['name'] ?? null;
                    $this->firstName = $name ? strtok(trim($name), ' ') : null;
                }, 'loadingName');
            }
        });
    }

    public function select(string $shopId): void
    {
        $shop = collect($this->shops)->firstWhere('id', $shopId);

        LocalState::current()->rememberShop($shop ?? ['id' => $shopId]);

        $this->replace('/dashboard');
    }

    public function platformLabel(?string $platform): string
    {
        return match ($platform) {
            'prestashop' => 'PrestaShop',
            'shopify' => 'Shopify',
            default => ucfirst((string) $platform),
        };
    }

    public function render(): View
    {
        return view('native.select-shop');
    }
}
