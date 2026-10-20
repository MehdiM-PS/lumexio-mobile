<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\AuthService;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class SelectShop extends NativeComponent
{
    use HandlesApiErrors;

    public array $shops = [];

    public ?string $firstName = null;

    public function mount(): void
    {
        $this->fetchShops();

        // Only greet when the picker actually shows — fetchShops() may have
        // already moved on to the dashboard.
        if (count($this->shops) !== 1 && ! collect($this->shops)->contains('id', LocalState::current()->shop_id)) {
            $name = $this->callApi(fn () => app(AuthService::class)->me())['name'] ?? null;
            $this->firstName = $name ? strtok(trim($name), ' ') : null;
        }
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
        $this->fetchShops();
    }

    private function fetchShops(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/shops'));

        $this->shops = $data['shops'] ?? [];

        $currentShopId = LocalState::current()->shop_id;

        if (filled($currentShopId) && collect($this->shops)->contains('id', $currentShopId)) {
            $this->select($currentShopId);

            return;
        }

        if (count($this->shops) === 1) {
            $this->select($this->shops[0]['id']);
        }
    }

    public function select(string $shopId): void
    {
        $shop = collect($this->shops)->firstWhere('id', $shopId);

        LocalState::current()->update(array_filter([
            'shop_id' => $shopId,
            'active_shop_name' => $shop['name'] ?? null,
            'active_shop_currency' => $shop['currency'] ?? null,
        ]));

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
