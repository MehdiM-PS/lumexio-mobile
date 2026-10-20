<?php

use App\Models\LocalState;
use App\NativeComponents\StockRestockTab;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function sampleRestockItem(array $overrides = []): array
{
    return array_merge([
        'product_id' => 1,
        'product_variant_id' => null,
        'name' => 'T-shirt bleu',
        'reference' => 'TS-001',
        'supplier_id' => 3,
        'supplier_name' => 'Fournisseur Textile SA',
        'supplier_reference' => null,
        'current_stock' => 4,
        'avg_monthly_sales' => 30,
        'demand_30d' => 30,
        'recommended_reorder_quantity' => 20,
        'days_until_stockout' => 4,
        'unit_cost' => 5.5,
        'sale_price' => 15.0,
        'commander_maintenant' => true,
    ], $overrides);
}

it('lists restock suggestions with the reorder quantity and cost', function () {
    Http::fake(['*/restock*' => Http::response(['suggestions' => [sampleRestockItem()]], 200)]);

    Native::test(StockRestockTab::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'restock-item-0-name' && ($n['props']['text'] ?? null) === 'T-shirt bleu')
        ->assertSee('À commander : 20')
        ->assertSee('110,00 €');
});

it('formats the reorder cost in the active shop currency', function () {
    LocalState::current()->update(['active_shop_currency' => 'GBP']);
    Http::fake(['*/restock*' => Http::response(['suggestions' => [sampleRestockItem()]], 200)]);

    Native::test(StockRestockTab::class)->assertSee('110,00 £');
});

it('sends the selected urgency to the API', function () {
    Http::fake(['*/restock*' => Http::response(['suggestions' => []], 200)]);

    Native::test(StockRestockTab::class)->call('setUrgency', 'urgent');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/restock') && ($request->data()['urgency'] ?? null) === 'urgent');
});

it('ignores an unknown urgency value', function () {
    Http::fake(['*/restock*' => Http::response(['suggestions' => []], 200)]);

    Native::test(StockRestockTab::class)->call('setUrgency', 'bogus')->assertSet('urgency', 'all');
});

it('shows the empty state', function () {
    Http::fake(['*/restock*' => Http::response(['suggestions' => []], 200)]);

    Native::test(StockRestockTab::class)->assertSee('Aucun produit à réapprovisionner.');
});
