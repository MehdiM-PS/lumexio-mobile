<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\Orders;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

function fakeOrdersEndpoints(array $orders = [], ?array $pagination = null, ?string $error = null, ?array $detail = null): void
{
    $stub = [
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/orders/stats*' => Http::response(['stats' => ['total_orders' => count($orders), 'total_revenue' => 300.0, 'avg_order_value' => 74.1, 'status_breakdown' => [], 'daily_breakdown' => []]], 200),
        '*/shops/*/order-statuses*' => Http::response(['statuses' => [
            ['id' => 1, 'name' => 'Paiement accepté', 'type' => 'in_progress'],
            ['id' => 2, 'name' => 'Livré', 'type' => 'delivered'],
            ['id' => 3, 'name' => 'Annulé', 'type' => 'cancelled_refunded'],
        ]], 200),
        '*/shops*' => Http::response(['shops' => []], 200),
        '*/billing*' => Http::response(['plan' => ['name' => 'Pro']], 200),
    ];

    if ($detail !== null) {
        $stub['*/orders/'.$detail['id'].'*'] = Http::response(['order' => $detail], 200);
    }

    $stub['*/orders*'] = $error !== null
        ? Http::response(['message' => $error], 500)
        : Http::response([
            'orders' => $orders,
            'pagination' => $pagination ?? ['current_page' => 1, 'last_page' => 1, 'per_page' => 100, 'total' => count($orders)],
        ], 200);

    Http::fake($stub);
}

function sampleOrder(array $overrides = []): array
{
    return array_merge([
        'id' => 1,
        'reference' => 'XKPQZA',
        'order_date' => '2026-10-19T14:32:00+00:00',
        'total_paid' => 99.90,
        'total_paid_tax_excl' => 86.40,
        'total_shipping' => 4.90,
        'payment_method' => 'Carte bancaire',
        'carrier_name' => 'Colissimo',
        'status' => '2',
        'status_label' => 'Paiement accepté',
        'customer' => ['id' => 1, 'firstname' => 'Camille', 'lastname' => 'Laurent', 'email' => 'camille@example.com'],
    ], $overrides);
}

beforeEach(function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
});

it('shows the order rows with client, reference, HT total and the status type', function () {
    fakeOrdersEndpoints(orders: [sampleOrder()]);

    Native::visit('/sales/orders')
        ->assertTabActive('Ventes')
        ->assertSee('Camille Laurent')
        ->assertSee('XKPQZA')
        ->assertSee('86,40 €')
        ->assertSee('Payée')
        ->assertSee('CL');
});

it('falls back to "Client invité" when the order has no customer', function () {
    fakeOrdersEndpoints(orders: [sampleOrder(['customer' => null])]);

    Native::test(Orders::class)->assertSee('Client invité');
});

it('scopes the period fetch to the last 30 days by default', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
    fakeOrdersEndpoints(orders: [sampleOrder()]);

    Native::test(Orders::class);

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/orders?')
        && ($request['start_date'] ?? null) === '2026-09-20'
        && ($request['end_date'] ?? null) === '2026-10-19');
});

it('filters rows by status type with the chips', function () {
    fakeOrdersEndpoints(orders: [
        sampleOrder(),
        sampleOrder(['id' => 2, 'reference' => 'ZXCVBN', 'status_label' => 'Annulé']),
    ]);

    $screen = Native::test(Orders::class);
    $screen->press('orders-status-cancelled_refunded');

    $screen->assertSee('ZXCVBN')->assertDontSee('XKPQZA');
});

it('computes the cancellation rate and the main payment method', function () {
    fakeOrdersEndpoints(orders: [
        sampleOrder(),
        sampleOrder(['id' => 2, 'status_label' => 'Annulé', 'payment_method' => 'PayPal']),
        sampleOrder(['id' => 3]),
        sampleOrder(['id' => 4]),
    ]);

    $kpis = collect(Native::test(Orders::class)->instance()->kpis())->keyBy('label');

    expect($kpis['Annulation']['value'])->toBe('25,0 %')
        ->and($kpis['Paiement']['value'])->toBe('Carte bancaire')
        ->and($kpis['Paiement']['hint'])->toBe('75 % des commandes');
});

it('switches the carrier meters between order share and shipping fees', function () {
    fakeOrdersEndpoints(orders: [
        sampleOrder(),
        sampleOrder(['id' => 2, 'carrier_name' => 'Chronopost', 'total_shipping' => 15.0]),
    ]);

    $screen = Native::test(Orders::class);
    expect(array_column($screen->instance()->carrierRows(), 'value'))->toBe(['50 %', '50 %']);

    $screen->changeTab('orders-carrier-mode', 1);

    expect(array_column($screen->instance()->carrierRows(), 'value'))->toContain('15 €');
});

it('searches orders server-side', function () {
    fakeOrdersEndpoints(orders: [sampleOrder()]);

    $screen = Native::test(Orders::class);
    $screen->set('search', 'Dupont');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/orders')
        && ($request['search'] ?? null) === 'Dupont');
});

it('opens the order detail sheet with its lines and net margin', function () {
    fakeOrdersEndpoints(orders: [sampleOrder()], detail: sampleOrder([
        'items' => [['product_name' => 'Bougie Figuier 220 g', 'quantity' => 2, 'total_price_tax_excl' => 50.0]],
        'margin' => 31.2,
    ]));

    $screen = Native::test(Orders::class);
    $screen->press('order-1');

    expect(findNodeByRef($screen->tree(), 'order-detail-sheet')['props']['visible'] ?? null)->toBeTruthy();
    $screen->assertSee('Bougie Figuier 220 g')->assertSee('31,20 €');

    // The sheet's own close button (or a swipe down) dismisses it.
    $screen->dismissSheet('closeOrder');
    expect($screen->get('selectedOrder'))->toBeNull();
});

it('shows a generic error instead of crashing on failure', function () {
    fakeOrdersEndpoints(error: 'boom');

    Native::test(Orders::class)
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'orders-error');
});

it('wires the shared header actions (shop switcher, account sheet, alerts) onto the screen', function () {
    fakeOrdersEndpoints();

    $screen = Native::test(Orders::class);

    $screen->call('openShopSwitcher')
        ->assertSet('shopSheetOpen', true);

    $screen->call('openAccountSheet')
        ->assertSet('accountSheetOpen', true)
        ->assertSet('shopSheetOpen', false);

    $screen->call('goAlerts')
        ->assertNavigatedTo('/alerts');
});

it('is fully accessible', function () {
    fakeOrdersEndpoints(orders: [sampleOrder()]);

    Native::test(Orders::class)->assertAccessible();
});
