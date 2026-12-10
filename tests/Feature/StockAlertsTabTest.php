<?php

use App\NativeComponents\StockAlertsTab;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function fakeLowStockEndpoints(array $items = [], ?array $overview = null, int $lastPage = 1): void
{
    Http::fake([
        '*/alerts/stock-overview*' => Http::response($overview ?? [
            'stats' => ['total' => 10, 'low_stock' => 3, 'out_of_stock' => 1],
            'valuation' => ['total_value' => 5000.0, 'total_quantity' => 200],
        ], 200),
        '*/alerts/low-stock-items*' => Http::response([
            'items' => $items,
            'pagination' => ['current_page' => 1, 'last_page' => $lastPage, 'per_page' => 50, 'total' => count($items)],
        ], 200),
    ]);
}

function lowStockItem(array $overrides = []): array
{
    return array_merge([
        'id' => 7, 'type' => 'product', 'name' => 'Huile CBD 10%', 'reference' => 'CBD-10', 'quantity' => 2, 'low_stock_threshold' => 5,
    ], $overrides);
}

it('shows the stock overview stats and valuation', function () {
    fakeLowStockEndpoints(items: [lowStockItem()]);

    Native::test(StockAlertsTab::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'stat-total' && ($n['props']['text'] ?? null) === '10')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'stat-low-stock' && ($n['props']['text'] ?? null) === '3')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'stat-out-of-stock' && ($n['props']['text'] ?? null) === '1')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'stock-valuation' && str_contains($n['props']['text'] ?? '', '5 000 €') && str_contains($n['props']['text'] ?? '', '200 unités'));
});

it('lists the low-stock products and variants with their stock and threshold', function () {
    fakeLowStockEndpoints(items: [lowStockItem(), lowStockItem(['id' => 9, 'type' => 'variant', 'name' => 'T-shirt Rouge / M', 'quantity' => 0, 'low_stock_threshold' => 3])]);

    Native::test(StockAlertsTab::class)
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'low-stock-product-7')
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'low-stock-variant-9')
        ->assertSee('Huile CBD 10%')
        ->assertSee('2 / 5')
        ->assertSee('0 / 3');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts/low-stock-items') && $request['filter'] === 'all');
});

it('filters on out-of-stock items via the real chip binding', function () {
    fakeLowStockEndpoints(items: [lowStockItem()]);

    $screen = Native::test(StockAlertsTab::class)
        ->assertElement('chip', fn (array $n): bool => ($n['ref'] ?? null) === 'chip-filter-out' && ($n['props']['on_change'] ?? null) === callbackIdFor("setFilter('out')"));

    $screen->call('setFilter', 'out');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts/low-stock-items') && $request['filter'] === 'out');
});

it('opens the item detail when a row is tapped', function () {
    fakeLowStockEndpoints(items: [lowStockItem()]);

    Native::test(StockAlertsTab::class)
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'low-stock-product-7' && ($n['on_press'] ?? null) === callbackIdFor("select('product', 7)"))
        ->call('select', 'product', 7);
});

it('loads the next page on demand', function () {
    fakeLowStockEndpoints(items: [lowStockItem()], lastPage: 2);

    Native::test(StockAlertsTab::class)
        ->assertElement('button', fn (array $n): bool => ($n['ref'] ?? null) === 'stock-alerts-load-more')
        ->call('loadMore');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts/low-stock-items') && (int) $request['page'] === 2);
});

it('shows an empty state when nothing is low', function () {
    fakeLowStockEndpoints();

    Native::test(StockAlertsTab::class)->assertSee('Aucun produit en stock bas.');
});

it('shows a generic error instead of crashing on failure', function () {
    Http::fake(['*' => fn () => throw new ConnectionException('offline')]);

    Native::test(StockAlertsTab::class)
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'stock-alerts-error');
});

it('wraps the entire screen in a refreshable element', function () {
    fakeLowStockEndpoints(items: [lowStockItem()]);

    $screen = Native::test(StockAlertsTab::class);

    expect($screen->tree()['type'])->toBe('refreshable');
    $screen->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'stat-total');
});

it('is fully accessible', function () {
    fakeLowStockEndpoints(items: [lowStockItem()]);

    Native::test(StockAlertsTab::class)->assertAccessible();
});
