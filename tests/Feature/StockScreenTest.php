<?php

use App\NativeComponents\Screens\Restock;
use App\NativeComponents\Screens\Stock;
use App\NativeComponents\Screens\SupplierOrderForm;
use App\NativeComponents\Screens\SupplierOrders;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
});

function stockPrediction(array $overrides = []): array
{
    return array_merge([
        'id' => 1, 'name' => 'Bougie Figuier 220 g', 'reference' => 'BF-220', 'quantity' => 18, 'low_stock_threshold' => 20,
        'days_until_stockout' => 4, 'demand_30d' => 135, 'recommended_reorder_quantity' => 240, 'recommended_reorder_date' => '2026-10-21',
        'expected_quantity' => 0, 'wholesale_price' => 6.9,
    ], $overrides);
}

function fakeStockScreenEndpoints(array $products = [], array $variants = [], array $suggestions = []): void
{
    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/alerts/stock-overview*' => Http::response(['stats' => ['total' => 223, 'low_stock' => 10, 'out_of_stock' => 2], 'valuation' => []], 200),
        '*/stock-depletion*' => Http::response(['stats' => ['critical' => 3]], 200),
        '*/stock-subscriptions*' => Http::response(['subscriptions' => [['product_id' => 2, 'product_variant_id' => null, 'subscriber_count' => 7]]], 200),
        '*/products/variants*' => Http::response(['variants' => $variants], 200),
        '*/products/categories*' => Http::response(['categories' => [['id' => 5, 'name' => 'Bougies']]], 200),
        '*/products*' => Http::response(['products' => $products], 200),
        '*/restock*' => Http::response(['suggestions' => $suggestions], 200),
        '*/suppliers*' => Http::response(['suppliers' => ['data' => [['id' => 9, 'name' => 'Atelier Cire & Co'], ['id' => 10, 'name' => 'Verrerie du Sud']]]], 200),
        '*/supplier-orders*' => Http::response(['order' => ['id' => 'new-1'], 'orders' => ['data' => [], 'pagination' => ['last_page' => 1]], 'stats' => ['total' => 24, 'pending' => 5, 'pending_value' => 6840, 'received_month' => 7]], 200),
    ]);
}

function restockSuggestion(array $overrides = []): array
{
    return array_merge([
        'product_id' => 1, 'product_variant_id' => null, 'name' => 'Bougie Figuier 220 g', 'reference' => 'BF-220',
        'supplier_id' => 9, 'supplier_name' => 'Atelier Cire & Co', 'supplier_reference' => 'ACC-F220',
        'current_stock' => 18, 'avg_monthly_sales' => 128, 'demand_30d' => 135, 'recommended_reorder_quantity' => 240,
        'days_until_stockout' => 4, 'unit_cost' => 6.9, 'sale_price' => 25, 'commander_maintenant' => false,
    ], $overrides);
}

it('shows the Stock tab with status cards and prediction rows', function () {
    fakeStockScreenEndpoints([
        stockPrediction(),
        stockPrediction(['id' => 2, 'name' => 'Bougie Ambre 300 g', 'reference' => 'BA-300', 'quantity' => 0, 'days_until_stockout' => null, 'expected_quantity' => 120]),
    ]);

    Native::visit('/stock')
        ->assertTabActive('Stock')
        ->assertSee('Produits actifs')
        ->assertSee('223')
        ->assertSee('Rupture < 7 j')
        ->assertSee('Bougie Figuier 220 g')
        ->assertSee('Urgent')
        ->assertSee('4 j')
        ->assertSee('dem. 30 j : 135')
        ->assertSee('Commander avant le 21/10')
        ->assertSee('+120 attendu')
        ->assertSee('Commander maintenant')
        ->assertSee('7 en attente');
});

it('filters rows by status card', function () {
    fakeStockScreenEndpoints([
        stockPrediction(),
        stockPrediction(['id' => 3, 'name' => 'Savon Lavande', 'days_until_stockout' => 38]),
    ]);

    $screen = Native::test(Stock::class);
    $screen->press('stock-status-ok');

    $screen->assertSee('Savon Lavande')->assertDontSee('Bougie Figuier 220 g');
});

it('marks a product whose stock the shop does not track instead of calling it out of stock', function () {
    fakeStockScreenEndpoints([
        stockPrediction(['id' => 4, 'name' => 'Carte cadeau', 'quantity' => 0, 'days_until_stockout' => null, 'tracks_stock' => false]),
    ]);

    $screen = Native::test(Stock::class)
        ->assertSee('Non suivi')
        ->assertSee('Stock non suivi par la boutique')
        ->assertDontSee('Commander maintenant');

    $screen->press('stock-status-out')->assertDontSee('Carte cadeau');
});

it('opens a product on its item detail', function () {
    fakeStockScreenEndpoints([stockPrediction()]);

    Native::test(Stock::class)->press('stock-item-product-1')->assertNavigatedTo('/stock/item/product/1');
});

it('applies the category filter server-side', function () {
    fakeStockScreenEndpoints([stockPrediction()]);

    $screen = Native::test(Stock::class);
    $screen->call('openFilters');
    $screen->call('toggleCategory', 5);
    $screen->press('stock-filters-apply');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/products?') && in_array(5, (array) ($request['category_ids'] ?? [])));
});

it('groups restock suggestions by supplier and opens the prefilled form for one supplier', function () {
    fakeStockScreenEndpoints(suggestions: [restockSuggestion(), restockSuggestion(['product_id' => 2, 'name' => 'Diffuseur Cèdre', 'supplier_id' => 10, 'supplier_name' => 'Verrerie du Sud'])]);

    $screen = Native::visit('/stock/restock')
        ->assertSee('2 produit(s) à réapprovisionner auprès de 2 fournisseur(s).')
        ->assertSee('Atelier Cire & Co')
        ->assertSee('240 à commander')
        ->assertSee('1 656 € HT');

    $screen->press('restock-toggle-p1');
    expect($screen->instance()->cart()['count'])->toBe(1);

    $screen->press('restock-create');

    $screen->assertNavigatedTo('/supplier-orders/create');
});

it('drafts one order per supplier when the cart spans several', function () {
    fakeStockScreenEndpoints(suggestions: [restockSuggestion(), restockSuggestion(['product_id' => 2, 'supplier_id' => 10, 'supplier_name' => 'Verrerie du Sud'])]);

    $screen = Native::test(Restock::class);
    $screen->press('restock-group-toggle-9');
    $screen->press('restock-group-toggle-10');
    $screen->press('restock-create');

    expect(Http::recorded()->filter(fn ($pair) => $pair[0]->method() === 'POST' && str_ends_with((string) $pair[0]->url(), '/supplier-orders'))->count())->toBe(2);
    $screen->assertReplacedWith('/stock/supplier-orders');
});

it('lists supplier orders with their stats', function () {
    fakeStockScreenEndpoints();

    Native::visit('/stock/supplier-orders')
        ->assertTabActive('Stock')
        ->assertSee('Total commandes')
        ->assertSee('24')
        ->assertSee('6 840 €')
        ->assertSee('Masquer les terminées');
});

it('filters supplier orders by status server-side', function () {
    fakeStockScreenEndpoints();

    Native::test(SupplierOrders::class)->press('supplier-orders-status-brouillon');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/supplier-orders') && ($request['status'] ?? null) === 'brouillon');
});

it('saves a prefilled supplier-order draft', function () {
    fakeStockScreenEndpoints();

    $screen = Native::test(SupplierOrderForm::class, data: [
        'supplier_id' => 9,
        'items' => [['product_id' => 1, 'product_variant_id' => null, 'name' => 'Bougie Figuier 220 g', 'reference' => 'BF-220', 'supplier_reference' => 'ACC-F220', 'stock' => 18, 'quantity' => 240, 'recommended' => 240, 'unit_cost' => 6.9]],
    ]);

    expect($screen->get('supplierName'))->toBe('Atelier Cire & Co');
    $screen->assertSee('1 656,00 €');

    $screen->press('so-form-plus-0');
    $screen->press('so-form-save');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && str_ends_with((string) $request->url(), '/supplier-orders')
        && $request['supplier_id'] === 9
        && $request['items'][0]['quantity'] === 250);
    $screen->assertReplacedWith('/supplier-orders/new-1');
});

it('is fully accessible', function () {
    fakeStockScreenEndpoints([stockPrediction()], suggestions: [restockSuggestion()]);

    Native::test(Stock::class)->assertAccessible();
    Native::test(Restock::class)->assertAccessible();
    Native::test(SupplierOrders::class)->assertAccessible();
    Native::test(SupplierOrderForm::class)->assertAccessible();
});

it('switches to a sibling Stock section from its chip', function () {
    fakeStockScreenEndpoints();

    Native::visit('/stock')
        ->press('stock-section-supplier-orders')
        ->assertReplacedWith('/stock/supplier-orders');
});

it('paints expired cached data without waiting, then revalidates on the next poll', function () {
    fakeStockScreenEndpoints([stockPrediction(['id' => 1, 'name' => 'Bougie Figuier'])]);
    Native::test(Stock::class);
    $this->travel(5)->minutes();
    $sentBefore = count(Http::recorded());

    $screen = Native::test(Stock::class);

    expect($screen->instance()->items[0]['name'] ?? null)->toBe('Bougie Figuier')
        ->and(count(Http::recorded()))->toBe($sentBefore);

    $screen->call('revalidateStaleData');
    $sentAfterRevalidation = count(Http::recorded());
    $screen->call('revalidateStaleData');

    expect($sentAfterRevalidation)->toBeGreaterThan($sentBefore)
        ->and(count(Http::recorded()))->toBe($sentAfterRevalidation);
});
