<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class SelectShop extends NativeComponent
{
    use HandlesApiErrors;

    public array $shops = [];

    public function mount(): void
    {
        $this->fetchShops();
    }

    public function retry(): void
    {
        $this->fetchShops();
    }

    public function refresh(): void
    {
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
        $shop = collect($this->shops)->firstWhere('id', $shopId) ?? ['id' => $shopId];

        LocalState::current()->selectShop($shop);

        $this->replace('/dashboard');
    }

    public function render(): View
    {
        return view('native.select-shop');
    }
}
