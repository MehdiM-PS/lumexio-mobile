<?php

use App\NativeComponents\Screens\Customers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

function fakeCustomersEndpoints(bool $locked = false): void
{
    $gated = fn (array $body) => $locked
        ? Http::response(['message' => 'Fonctionnalité non incluse dans votre plan'], 403)
        : Http::response($body, 200);

    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/segments/stats*' => $gated(['total_customers' => 526, 'segments' => [
            ['name' => 'vip', 'customers_count' => 214, 'percentage' => 40.7, 'total_revenue' => 52300.0, 'avg_spent' => 244.4],
            ['name' => 'at_risk', 'customers_count' => 312, 'percentage' => 59.3, 'total_revenue' => 31400.0, 'avg_spent' => 100.6],
        ]]),
        '*/segments/vip/customers*' => $gated(['customers' => [
            ['id' => 1, 'firstname' => 'Sarah', 'lastname' => 'Benali', 'total_spent' => 1024, 'last_order_at' => '2026-08-02T10:00:00+00:00'],
            ['id' => 2, 'firstname' => 'Julie', 'lastname' => 'Garnier', 'total_spent' => 1310, 'last_order_at' => '2026-09-30T10:00:00+00:00'],
        ]]),
        '*/customers/stats*' => Http::response(['stats' => ['total_customers' => 2478, 'active_customers' => 1650, 'newsletter_subscribers' => 980]], 200),
        '*/churn*' => $gated([
            'summary' => ['total' => 2478, 'high_risk' => 120, 'medium_risk' => 300, 'low_risk' => 2058, 'avg_churn_probability' => 0.23],
            'trend' => ['labels' => ['01/08', '01/10'], 'values' => [24.8, 23.0]],
            'predictions' => ['data' => [
                ['id' => 1, 'churn_probability' => 0.82, 'risk_level' => 'high', 'current_segment' => 'at_risk', 'customer' => ['firstname' => 'Camille', 'lastname' => 'Laurent', 'total_spent' => 612]],
            ]],
        ]),
    ]);
}

it('shows the segments, the selected segment\'s retention plan and the churn list', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
    fakeCustomersEndpoints();

    Native::visit('/sales/customers')
        ->assertTabActive('Ventes')
        ->assertSee('Clients segmentés')
        ->assertSee('526')
        ->assertSee('VIP')
        ->assertSee('Plan d\'action rétention')
        ->assertSee('Programme de fidélité exclusif avec avantages premium')
        ->assertSee('Attrition clients')
        ->assertSee('23 %')
        ->assertSee('−1,8 pt')
        ->assertSee('Camille Laurent')
        ->assertSee('82 %');
});

it('switches the segment detail card', function () {
    fakeCustomersEndpoints();

    $screen = Native::test(Customers::class);
    $screen->press('customers-segment-at_risk');

    $screen->assertSee('Campagne de réactivation urgente');
});

it('lists VIPs quiet for longer than the selected threshold', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
    fakeCustomersEndpoints();

    $screen = Native::test(Customers::class); // 30 days by default
    expect(array_column($screen->instance()->quietVips(), 'name'))->toBe(['Sarah Benali']);

    $screen->changeTab('customers-vip-days', 3); // 90 days
    expect(findNodeByRef($screen->tree(), 'customers-vip-all-active'))->not->toBeNull();
});

it('re-fetches churn predictions for the selected risk level', function () {
    fakeCustomersEndpoints();

    Native::test(Customers::class)->press('customers-risk-high');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/churn') && ($request['risk'] ?? null) === 'high');
});

it('shows the locked state when the plan excludes RFM', function () {
    fakeCustomersEndpoints(locked: true);

    $screen = Native::test(Customers::class);

    expect(findNodeByRef($screen->tree(), 'customers-locked'))->not->toBeNull();
    expect(findNodeByRef($screen->tree(), 'customers-churn'))->toBeNull();
});

it('is fully accessible', function () {
    fakeCustomersEndpoints();

    Native::test(Customers::class)->assertAccessible();
});
