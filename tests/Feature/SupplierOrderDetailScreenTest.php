<?php

use App\NativeComponents\Screens\SupplierOrderDetail;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function fakeSupplierOrderDetailEndpoint(array $order, ?string $error = null): void
{
    if ($error !== null) {
        Http::fake([
            '*/suppliers/*' => Http::response(['supplier' => []], 200),
            '*/supplier-orders/*' => Http::response(['message' => $error], 500),
        ]);

        return;
    }

    Http::fake([
        '*/suppliers/*' => Http::response(['supplier' => ['id' => 1, 'name' => 'Fournisseur Textile SA', 'phone' => '0102030405', 'email' => 'contact@textile.test']], 200),
        '*/supplier-orders/*' => Http::response(['order' => $order], 200),
    ]);
}

function sampleSupplierOrderDetail(array $overrides = []): array
{
    return array_merge([
        'id' => 'a1b2c3d4-0000-0000-0000-000000000001',
        'reference' => 'CF-20260815-0001',
        'name' => null,
        'status' => 'commandee',
        'status_label' => 'Commandée',
        'status_color' => '#3b82f6',
        'total_ht' => 450.0,
        'expected_delivery_date' => '2026-08-25',
        'delivered_at' => null,
        'notes' => null,
        'supplier' => ['id' => 1, 'name' => 'Fournisseur Textile SA'],
        'allowed_transitions' => ['en_cours', 'recue_partielle', 'recue', 'annulee'],
        'created_at' => now()->toIso8601String(),
    ], [
        'items' => [
            ['id' => 1, 'supplier_reference' => 'REF-1', 'quantity' => 10, 'unit_cost' => 5.0, 'total_cost' => 50.0, 'received_quantity' => 0, 'product_id' => 1, 'product_variant_id' => null, 'product_name' => 'T-shirt bleu', 'product_reference' => 'TS-BLUE', 'variant_name' => null, 'variant_reference' => null],
        ],
        'status_histories' => [
            ['id' => 1, 'from_status' => null, 'to_status' => 'brouillon', 'user' => ['id' => 1, 'name' => 'Jean'], 'created_at' => now()->toIso8601String()],
        ],
        'margin' => ['total_revenue_ht' => 80.0, 'margin_euros' => 30.0, 'margin_percent' => 37.5, 'has_partial_prices' => false],
    ], $overrides);
}

it('renders an inline top bar with the reference and a back button, hoisted into native chrome', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail());

    Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])])
        ->assertNavTitle('CF-20260815-0001')
        ->assertElement('native_root_stack', fn (array $n): bool => ($n['props']['back'] ?? null) === true);
});

it('paints instantly from navigation data then hydrates line items via loadDetail', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789']));

    $screen = Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])]);

    expect($screen->get('order')['items'])->toHaveCount(1);
    $screen->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'so-detail-item-1-name' && ($n['props']['text'] ?? null) === 'T-shirt bleu');
});

it('shows the steps, supplier, totals with margin and the status history', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789']));

    Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])])
        ->assertSee('Commandée')
        ->assertSee('Fournisseur Textile SA')
        ->assertSee('450 €')
        ->assertSee('30 €') // marge brute
        ->assertSee('Historique des statuts')
        ->assertSee('Jean')
        ->assertSee('a créé la commande');
});

it('marks an ordered order in transit from the primary action', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789']));

    $screen = Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])]);
    expect(findNodeByRef($screen->tree(), 'so-detail-primary')['on_press'] ?? null)->toBe(callbackIdFor('markInTransit'));

    $screen->press('so-detail-primary');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/transition') && ($request['status'] ?? null) === 'en_cours');
});

it('asks for confirmation before placing a draft order', function () {
    $draft = sampleSupplierOrderDetail(['id' => 'xyz-789', 'status' => 'brouillon', 'allowed_transitions' => ['commandee', 'annulee']]);
    fakeSupplierOrderDetailEndpoint($draft);

    $screen = Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => $draft]);
    $screen->press('so-detail-primary');
    $screen->assertSee('Passer la commande au fournisseur ?');
    Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/transition'));

    $screen->press('so-detail-confirm-yes');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/transition') && ($request['status'] ?? null) === 'commandee');
});

it('records a partial reception with the quantities entered', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789', 'status' => 'en_cours']));

    $screen = Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789', 'status' => 'en_cours'])]);
    $screen->press('so-detail-primary'); // Enregistrer une réception
    expect($screen->get('receiving'))->toBeTrue();

    $screen->press('so-receive-1-minus');
    $screen->press('so-receive-confirm');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/receive') && ($request['received_quantities'][1] ?? null) === 0);
});

it('marks every line fully received', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789']));

    Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])])
        ->call('markFullyReceived');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/receive') && ($request['received_quantities'][1] ?? null) === 10);
});

it('cancels from the menu after confirmation', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789']));

    $screen = Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])]);
    expect(navBarActionNode($screen->tree(), 'menu-cancel')['props']['destructive'] ?? null)->toBeTrue();
    $screen->press('askCancel');
    $screen->press('so-detail-confirm-yes');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/transition') && ($request['status'] ?? null) === 'annulee');
});

it('duplicates the order and navigates to the new one', function () {
    Http::fake([
        '*/suppliers/*' => Http::response(['supplier' => ['id' => 1, 'name' => 'Fournisseur Textile SA']], 200),
        '*/supplier-orders/xyz-789/duplicate' => Http::response(['order' => sampleSupplierOrderDetail(['id' => 'new-order-999'])], 201),
        '*/supplier-orders/*' => Http::response(['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])], 200),
    ]);

    $screen = Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])]);
    $screen->assertNavAction('menu-duplicate');
    $screen->press('duplicate');

    $screen->assertNavigatedTo('/supplier-orders/new-order-999');
});

it('shows a generic error instead of crashing on failure', function () {
    fakeSupplierOrderDetailEndpoint([], error: 'boom');

    Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])])
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'so-detail-error');
});

it('wraps its content in a refreshable element wired to loadDetail', function () {
    fakeSupplierOrderDetailEndpoint(sampleSupplierOrderDetail(['id' => 'xyz-789']));

    Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => sampleSupplierOrderDetail(['id' => 'xyz-789'])])
        ->assertElement('refreshable', fn (array $n): bool => ($n['props']['on_refresh'] ?? null) === callbackIdFor('loadDetail'));
});

it('names a variant line with its product and flags lines of deleted products', function () {
    $order = sampleSupplierOrderDetail(['id' => 'xyz-789', 'items' => [
        ['id' => 1, 'supplier_reference' => 'REF-1', 'quantity' => 10, 'unit_cost' => 5.0, 'total_cost' => 50.0, 'received_quantity' => 0, 'product_id' => 1, 'product_variant_id' => 4, 'product_name' => 'T-shirt bleu', 'product_reference' => 'TS-BLUE', 'variant_name' => 'Taille M', 'variant_reference' => 'TS-BLUE-M', 'targets_deleted_stock' => true],
    ]]);
    fakeSupplierOrderDetailEndpoint($order);

    Native::test(SupplierOrderDetail::class, params: ['id' => 'xyz-789'], data: ['order' => $order])
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'so-detail-item-1-name' && ($n['props']['text'] ?? null) === 'T-shirt bleu — Taille M')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'so-detail-item-1-deleted');
});
