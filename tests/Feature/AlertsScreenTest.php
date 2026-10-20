<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\Alerts;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function fakeAlertsScreenEndpoints(array $alerts = [], ?array $stats = null, ?string $error = null, ?array $user = null): void
{
    if ($error !== null) {
        // /auth/me is stubbed in this branch too (matching
        // fakeOrdersEndpoints/fakeForecastsEndpoint): Alerts::refresh() calls
        // loadCurrentUser() before the /alerts fetch, so leaving it unstubbed
        // would be a stray request (see tests/Pest.php) AND would make this
        // branch's assertions depend on loadCurrentUser() happening to run
        // first — the 500 below must be the only failure under test.
        Http::fake([
            '*/auth/me*' => Http::response(['user' => $user ?? ['name' => 'Test User', 'email' => 'test@example.com']], 200),
            '*/alerts*' => Http::response(['message' => $error], 500),
        ]);

        return;
    }

    Http::fake([
        '*/alerts/*/read' => Http::response(['message' => 'Alerte marquée comme lue'], 200),
        '*/alerts/read-all' => Http::response(['message' => 'Alertes marquées comme lues', 'count' => count($alerts)], 200),
        '*/alerts/delete-read' => Http::response(['message' => 'Alertes lues supprimées', 'count' => 1], 200),
        '*/alerts/stats*' => Http::response(['stats' => $stats ?? ['total' => count($alerts), 'unread' => 0, 'critical_unread' => 0, 'today' => 0]], 200),
        '*/alerts*' => Http::response(['alerts' => $alerts, 'pagination' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => count($alerts)]], 200),
        // Alerts now mixes in HasHeaderChrome and loads the current user via
        // loadCurrentUser() on refresh() (Task 9) — left unfaked, /auth/me
        // falls through unmatched and throws.
        '*/auth/me*' => Http::response(['user' => $user ?? ['name' => 'Test User', 'email' => 'test@example.com']], 200),
    ]);
}

function sampleAlert(array $overrides = []): array
{
    return array_merge([
        'id' => 1,
        'type' => 'sales_drop',
        'type_label' => 'Baisse des ventes',
        'type_icon' => 'trending.down',
        'severity' => 'critical',
        'severity_color' => '#ef4444',
        'title' => 'Chute de revenus',
        'message' => 'Le CA a chuté de 30% cette semaine.',
        'is_read' => false,
        'is_sent' => true,
        'sent_at' => now()->toIso8601String(),
        'data' => [],
        'created_at' => now()->toIso8601String(),
    ], $overrides);
}

it('is a pushed screen with a back button and the unread count', function () {
    fakeAlertsScreenEndpoints([sampleAlert()], ['total' => 7, 'unread' => 4, 'critical_unread' => 2, 'today' => 3]);

    Native::visit('/alerts')
        ->assertNavTitle('Alertes')
        ->assertElement('native_root_stack', fn (array $n): bool => ($n['props']['back'] ?? null) === true)
        ->assertSee('Signaux détectés automatiquement : stock, commandes, ventes et marges.');
});

it('shows the stat tiles and alert rows with type, date and notification badge', function () {
    fakeAlertsScreenEndpoints([sampleAlert()], ['total' => 7, 'unread' => 4, 'critical_unread' => 2, 'today' => 3]);

    Native::test(Alerts::class)
        ->assertSee('Non lues')
        ->assertSee('Critiques')
        ->assertSee('Aujourd’hui')
        ->assertSee('Chute de revenus')
        ->assertSee('Non lue')
        ->assertSee('Baisse des ventes')
        ->assertSee('Notifié');
});

it('colors the alert icon tile by severity', function () {
    fakeAlertsScreenEndpoints([
        sampleAlert(['id' => 1, 'severity' => 'critical']),
        sampleAlert(['id' => 2, 'severity' => 'warning']),
    ]);

    $tree = Native::test(Alerts::class)->tree();

    expect(findNodeByRef($tree, 'alert-1-dot')['style']['bg_color'] ?? null)
        ->not->toBe(findNodeByRef($tree, 'alert-2-dot')['style']['bg_color'] ?? null);
});

it('filters by severity with the chips', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->press('alerts-severity-warning');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts?') && ($request['severity'] ?? null) === 'warning');
});

it('shows only unread critical alerts from the Critiques tile', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->press('alerts-stat-critical');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts?')
        && ($request['severity'] ?? null) === 'critical'
        && in_array($request['is_read'] ?? null, [false, 0, '0'], true));
});

it('filters by type using the select', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->call('setTypeFilter', 'Stock bas');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts?') && ($request['type'] ?? null) === 'stock_low');
});

it('requests unread-only alerts with the toggle', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->press('alerts-unread-only');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts?') && in_array($request['is_read'] ?? null, [false, 0, '0'], true));
});

it('marks a single alert as read', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->press('alert-1-mark-read');

    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with((string) $request->url(), '/alerts/1/read'));
});

it('marks all alerts as read', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->press('alerts-mark-all-read');

    Http::assertSent(fn ($request) => str_ends_with((string) $request->url(), '/alerts/read-all'));
});

it('asks for confirmation before deleting read alerts', function () {
    fakeAlertsScreenEndpoints([sampleAlert()], ['total' => 7, 'unread' => 4, 'critical_unread' => 2, 'today' => 3]);

    $screen = Native::test(Alerts::class);
    $screen->press('alerts-delete-read');

    $screen->assertSee('3 alerte(s) déjà lue(s) seront définitivement supprimées.');
    Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/alerts/delete-read'));

    $screen->press('alerts-delete-confirm');

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/alerts/delete-read'));
    expect($screen->get('confirmingDelete'))->toBeFalse();
});

it('does not delete read alerts when the confirmation is cancelled', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    $screen = Native::test(Alerts::class);
    $screen->press('alerts-delete-read');
    $screen->press('alerts-delete-cancel');

    Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/alerts/delete-read'));
});

it('shows an empty state when there are no alerts', function () {
    fakeAlertsScreenEndpoints([]);

    Native::test(Alerts::class)->assertSee('Aucune alerte pour le moment')->assertSee('Tout va bien !');
});

it('shows a generic error instead of crashing on failure', function () {
    fakeAlertsScreenEndpoints(error: 'boom');

    Native::test(Alerts::class)
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-error');
});

it('caches the unread alert count in LocalState on refresh', function () {
    fakeAlertsScreenEndpoints([sampleAlert()], ['total' => 7, 'unread' => 4, 'critical_unread' => 2, 'today' => 3]);

    Native::test(Alerts::class);

    expect(LocalState::current()->fresh()->unread_alert_count)->toBe(4);
});

it('is fully accessible', function () {
    fakeAlertsScreenEndpoints([sampleAlert()]);

    Native::test(Alerts::class)->assertAccessible();
});
