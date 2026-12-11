<?php

use App\Models\LocalState;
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
            ['date' => '2026-10-19', 'date_formatted' => '19/10', 'quantity' => 18, 'closing_quantity' => 18, 'quantity_sold' => 6, 'restocked_quantity' => 0, 'other_out_quantity' => 0, 'receptions' => []],
            ['date' => '2026-10-18', 'date_formatted' => '18/10', 'quantity' => 24, 'closing_quantity' => 24, 'quantity_sold' => 4, 'restocked_quantity' => 0, 'other_out_quantity' => 12, 'receptions' => []],
            ['date' => '2026-10-17', 'date_formatted' => '17/10', 'quantity' => 40, 'closing_quantity' => 40, 'quantity_sold' => 2, 'restocked_quantity' => 30, 'other_out_quantity' => 0, 'receptions' => [
                ['public_id' => '9b1f0e64-1c2d-4e5f-8a9b-0c1d2e3f4a5b', 'reference' => 'CF-2026-014'],
            ]],
        ], 'totals' => [
            'opening_quantity' => 12, 'quantity_sold' => 12, 'restocked_quantity' => 30, 'restock_days' => 1,
            'other_out_quantity' => 12, 'closing_quantity' => 18, 'variation' => 6,
        ]], 200),
        '*/products/1/threshold' => Http::response(['product' => ['low_stock_threshold' => 30]], 200),
        '*/products/1/lead-time' => Http::response(['product' => ['supplier_lead_time_days' => 7, 'own_supplier_lead_time_days' => 7, 'lead_time_follows_supplier' => false]], 200),
        '*/products/1/order-terms' => Http::response(['product' => ['min_order_quantity' => 24, 'pack_size' => 12]], 200),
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

    expect($stats['Variation'])->toBe('+6')
        ->and($stats['Stock min'])->toBe('18');
});

it('shows where the period\'s stock went: sold, restocked and other outs', function () {
    fakeItemDetailEndpoints();

    $movements = collect(Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])->instance()->movementStats())->pluck('value', 'key');

    expect($movements['sold'])->toBe('−12')
        ->and($movements['restocked'])->toBe('+30')
        ->and($movements['other-out'])->toBe('−12');
});

it('lists the supplier receptions of the period and opens them', function () {
    fakeItemDetailEndpoints();

    Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])
        ->assertSee('CF-2026-014')
        ->assertSee('reçue le 17/10')
        ->press('item-reception-9b1f0e64-1c2d-4e5f-8a9b-0c1d2e3f4a5b')
        ->assertNavigatedTo('/supplier-orders/9b1f0e64-1c2d-4e5f-8a9b-0c1d2e3f4a5b');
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

it('makes the product follow its supplier\'s lead time when the field is emptied', function () {
    fakeItemDetailEndpoints();

    $screen = Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()]);
    $screen->set('leadTimeInput', '');
    $screen->press('item-lead-time-save');

    Http::assertSent(fn ($request) => str_ends_with((string) $request->url(), '/products/1/lead-time') && array_key_exists('supplier_lead_time_days', $request->data()) && $request['supplier_lead_time_days'] === null);
});

it('leaves the lead time field empty and names the supplier delay when the product follows it', function () {
    fakeItemDetailEndpoints(itemDetailProduct(['supplier_lead_time_days' => 15, 'own_supplier_lead_time_days' => null, 'lead_time_follows_supplier' => true]));

    $screen = Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()]);

    expect($screen->get('leadTimeInput'))->toBe('');
    $screen->assertSee('Délai fournisseur 15 j (fournisseur)')
        ->assertSee('Vide : suit le délai du fournisseur (15 j).');
});

it('saves the minimum order quantity and pack size, clearing an empty one', function () {
    fakeItemDetailEndpoints();

    $screen = Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()]);
    $screen->set('minOrderQuantityInput', '24');
    $screen->set('packSizeInput', '');
    $screen->press('item-order-terms-save');

    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && str_ends_with((string) $request->url(), '/products/1/order-terms')
        && $request['min_order_quantity'] === 24 && $request['pack_size'] === null);
    expect(findNodeByRef($screen->tree(), 'item-order-terms-saved'))->not->toBeNull();
});

it('flags a product whose stock the shop does not track', function () {
    fakeItemDetailEndpoints(itemDetailProduct(['tracks_stock' => false]));

    Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()])
        ->assertSee('Stock non suivi')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'item-days-left');
});

it('hides the settings from a member whose role can only read the stock page', function () {
    LocalState::current()->update(['shop_permissions' => ['stock' => 'read']]);
    fakeItemDetailEndpoints();

    $screen = Native::test(ItemDetail::class, params: ['type' => 'product', 'id' => 1], data: ['item' => itemDetailProduct()]);

    expect(findNodeByRef($screen->tree(), 'item-settings'))->toBeNull();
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
