<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Support\Money;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Stock › Tendances de stock: stock level vs units sold over time, stock
 * value, and the products depleting fastest (GET /stock-depletion and
 * /alerts/stock-overview).
 */
#[Lazy]
class StockTrends extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public array $depletion = ['stats' => [], 'aggregate_chart' => ['labels' => [], 'quantity' => [], 'sold' => []], 'fastest_depleting' => []];

    public array $valuation = [];

    public function mount(): void
    {
        $this->loadCurrentUser();
        $this->loadFromCache();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function refresh(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->load());
    }

    protected function load(): void
    {
        $this->resetApiError();

        $this->fetchApi([
            'depletion' => ['/stock-depletion'],
            'overview' => ['/alerts/stock-overview'],
        ], function (array $r): void {
            $this->depletion = $r['depletion'] ?? $this->depletion;
            $this->valuation = $r['overview']['valuation'] ?? [];
        });
    }

    /** @return list<array{label: string, value: string, tone: string}> */
    public function kpis(): array
    {
        $stats = $this->depletion['stats'] ?? [];

        return [
            ['label' => 'Valeur du stock', 'value' => Money::format($this->valuation['total_value'] ?? $stats['total_stock_value'] ?? 0, 0), 'tone' => 'on-surface'],
            ['label' => 'Unités en stock', 'value' => number_format((int) ($this->valuation['total_quantity'] ?? 0), 0, ',', ' '), 'tone' => 'on-surface'],
            ['label' => 'Couverture moyenne', 'value' => (int) ($stats['avg_days_until_stockout'] ?? 0).' j', 'tone' => 'on-surface'],
            ['label' => 'Rupture < 7 j', 'value' => (string) (int) ($stats['critical'] ?? 0), 'tone' => 'danger-fg'],
        ];
    }

    /** @return list<array{id: int, name: string, meta: string, days: int, percent: int}> */
    public function fastest(): array
    {
        return array_map(fn (array $product) => [
            'id' => $product['product_id'],
            'name' => (string) $product['name'],
            'meta' => ($product['reference'] ? $product['reference'].' · ' : '').'Stock '.(int) $product['quantity'].' · '.number_format((float) $product['daily_sales_rate'], 1, ',', ' ').'/j',
            'days' => (int) $product['days_until_stockout'],
            'percent' => (int) min(100, round($product['days_until_stockout'] / 30 * 100)),
        ], array_slice($this->depletion['fastest_depleting'] ?? [], 0, 8));
    }

    public function render(): View
    {
        return view('native.stock-trends');
    }
}
