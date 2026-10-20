<?php

use App\NativeComponents\Screens\ItemDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
});

function itemDetailProduct(array $overrides = []): array
{
    return array_merge([
        'type' => 'product', 'id' => 1, 'name' => 'Bougie Figuier 220 g', 'reference' => 'BF-220',
        'quantity' => 18, 'low_stock_threshold' => 25, 'supplier_lead_time_days' => 5,
        'supplier_name' => 'Atelier Cire & Co', 'category_name' => 'Bougies',
        'days_until_stockout' => 4, 'demand_30d' => 135, 'recommended_reorder_quantity' => 240, 'recommended_reorder_date' => '2026-10-21',
        'average_monthly_sales' => 128.4, 'expected_quantity' => 0, 'wholesale_price' => 6.9,
    ], $overrides);
}

function fakeItemDetailEndpoints(?array $product = null, array $history = []): void
{
    Http::fake([
        '*/products/stock-history*' => Http::response(['history' => $history ?: [
            ['date' => '2026-10-19', 'date_formatted' => '19/10', 'quantity' => 18, 'quantity_sold' => 6],
            ['date' => '2026-10-18', 'date_formatted' => '18/10', 'quantity' => 24, 'quantity_sold' => 4],
            ['date' => '2026-10-17', 'date_formatted' => '17/10', 'quantity' => 40, 'quantity_sold' => 2],
        ]], 200),
        '*/products/1/threshold' => Http::response(['product' => ['low_stock_threshold' => 30]], 200),
        '*/products/1/lead-time' => Http::response(['product' => ['supplier_lead_time_days' => 7]], 200),
        '*/products/1*' => Http::response(['product' => $product ?? itemDetailProduct()], 200),
        '*/stock-subscriptions*' => Http::response(['subscriptions' => [['product_id' => 1, 'product_variant_id' => null, 'subscriber_count' => 7]]], 200),
    ]);
}

it('shows the prediction hero, KPIs and settings for a product', function () {
    fakeItemDetailEndpoints();

    Native::visit('/stock/item/product/1', data: ['item' => itemDetailProduct()])
        ->assertNavTitle('Bougie Figuier 220 g')
        ->assertSee('Urgent')
        ->assertSee('BF-220')
        ->assertSee('Bougies · Atelier Cire & Co')
        ->assertSee('Commander avant le 21/10')
        ->assertSee('Rupture le 23/10')
        ->assertSee('Délai fournisseur 5 j')
        ->assertSee('Qté recommandée')
        ->assertSee('240')
        ->assertSee('dépassé')
        ->assertSee('7') // waiting customers
        ->assertSee('Réglages');
});

it('computes the stock history stats over the period', function () {
    fakeItemDetailEndpoints();

    $stats = collect(Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])->instance()->historyStats())->pluck('value', 'label');

    expect($stats['Variation'])->toBe('−22')
        ->and($stats['Stock min'])->toBe('18')
        ->and($stats['Total vendu'])->toBe('12');
});

it('re-fetches the stock history for another period', function () {
    fakeItemDetailEndpoints();

    Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])
        ->press('item-period-year');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/stock-history') && ($request['start_date'] ?? null) === '2025-10-20');
});

it('saves the threshold and shows the saved state', function () {
    fakeItemDetailEndpoints();

    $screen = Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()]);
    $screen->set('thresholdInput', '30');
    $screen->press('item-threshold-save');

    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && str_ends_with((string) $request->url(), '/products/1/threshold') && $request['threshold'] === 30);
    expect(findNodeByRef($screen->tree(), 'item-threshold-saved'))->not->toBeNull();
});

it('saves the supplier lead time', function () {
    fakeItemDetailEndpoints();

    $screen = Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()]);
    $screen->set('leadTimeInput', '7');
    $screen->press('item-lead-time-save');

    Http::assertSent(fn ($request) => str_ends_with((string) $request->url(), '/products/1/lead-time') && $request['supplier_lead_time_days'] === 7);
});

it('hides the settings for a variant', function () {
    fakeItemDetailEndpoints();

    $screen = Native::test(ItemDetail::class, params: ['type' => 'variant', 'id' => 1], data: ['item' => itemDetailProduct(['type' => 'variant', 'name' => 'Bougie Figuier — Mini'])]);

    expect(findNodeByRef($screen->tree(), 'item-settings'))->toBeNull();
});

it('opens a prefilled supplier order', function () {
    fakeItemDetailEndpoints();

    Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])
        ->press('item-new-supplier-order')
        ->assertNavigatedTo('/supplier-orders/create');
});

it('is fully accessible', function () {
    fakeItemDetailEndpoints();

    Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])->assertAccessible();
});
