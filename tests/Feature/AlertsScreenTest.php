<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\Alerts;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;
use Native\Mobile\Testing\TestableComponent;

/**
 * @param  array<string, list<array<string, mixed>>>  $levels
 */
function fakeAlertsScreenEndpoints(array $levels = [], ?array $stats = null, ?string $error = null): void
{
    if ($error !== null) {
        Http::fake(['*/alerts*' => Http::response(['message' => $error], 500)]);

        return;
    }

    Http::fake([
        '*/alerts/*/dismiss' => Http::response(['message' => 'Alerte ignorée'], 200),
        '*/alerts/*/snooze' => Http::response(['message' => 'Alerte mise en pause', 'snoozed_until' => now()->addDays(7)->toIso8601String()], 200),
        '*/alerts/stats*' => Http::response(['stats' => $stats ?? ['incident' => 0, 'action' => 0, 'signal' => 0, 'total' => 0]], 200),
        '*/alerts*' => Http::response(['levels' => array_merge(['incident' => [], 'action' => [], 'signal' => []], $levels)], 200),
    ]);
}

function isAlertsListRequest($request): bool
{
    return preg_match('#/alerts(\?|$)#', (string) $request->url()) === 1;
}

function sampleAlertItem(array $overrides = []): array
{
    return array_merge([
        'id' => 11,
        'type' => 'order_stuck',
        'level' => 'action',
        'title' => 'La commande #1042 est bloquée depuis 5 jours',
        'label' => 'Commande #1042',
        'impact_amount' => 89.9,
        'impact_formatted' => '90 €',
        'currency' => 'EUR',
        'action_url' => 'https://lumexio.tech/orders',
        'opened_at' => now()->subDays(5)->toIso8601String(),
        'dismissible' => true,
    ], $overrides);
}

function sampleAlertGroup(array $overrides = []): array
{
    return array_merge([
        'type' => 'order_stuck',
        'level' => 'action',
        'label' => 'Commande bloquée',
        'icon' => 'clock',
        'shop' => ['public_id' => 'shop-uuid', 'name' => 'Ma Boutique'],
        'count' => 1,
        'impact_amount' => 89.9,
        'impact_formatted' => '90 €',
        'currency' => 'EUR',
        'muted' => false,
        'items' => [sampleAlertItem()],
    ], $overrides);
}

/** Text of the counter inside the stat tile $key. */
function alertStatTileText(TestableComponent $screen, string $key): ?string
{
    $tile = findNodeByRef($screen->tree(), 'alerts-stat-'.$key);

    return collect($tile['children'] ?? [])->firstWhere('type', 'text')['props']['text'] ?? null;
}

it('is a pushed screen with a back button and the open count', function () {
    fakeAlertsScreenEndpoints(stats: ['incident' => 1, 'action' => 2, 'signal' => 0, 'total' => 3]);

    Native::visit('/alerts')
        ->assertNavTitle('Alertes')
        ->assertElement('native_root_stack', fn (array $n): bool => ($n['props']['back'] ?? null) === true);
});

it('shows the item counts per level', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]], stats: ['incident' => 2, 'action' => 5, 'signal' => 1, 'total' => 8]);

    $screen = Native::test(Alerts::class);

    expect(alertStatTileText($screen, 'total'))->toBe('8')
        ->and(alertStatTileText($screen, 'incident'))->toBe('2')
        ->and(alertStatTileText($screen, 'action'))->toBe('5')
        ->and(alertStatTileText($screen, 'signal'))->toBe('1');
});

it('keeps the open count for the header bell badge', function () {
    fakeAlertsScreenEndpoints(stats: ['incident' => 1, 'action' => 2, 'signal' => 0, 'total' => 3]);

    Native::test(Alerts::class);

    expect(LocalState::current()->fresh()->unread_alert_count)->toBe(3);
});

it('lists each group under its level with its label, count and items', function () {
    fakeAlertsScreenEndpoints(levels: [
        'incident' => [sampleAlertGroup(['type' => 'sync_failure', 'level' => 'incident', 'label' => 'Échec de synchronisation', 'impact_amount' => null, 'impact_formatted' => null, 'items' => [sampleAlertItem(['id' => 21, 'label' => 'Synchronisation des commandes', 'title' => 'Synchronisation des commandes', 'impact_amount' => null, 'impact_formatted' => null])]])],
        'action' => [sampleAlertGroup()],
    ]);

    Native::test(Alerts::class)
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-incident')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-action')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-signal')
        ->assertSee('Échec de synchronisation · 1')
        ->assertSee('Commande bloquée · 1')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-label' && ($n['props']['text'] ?? null) === 'Commande #1042 · 90 €')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-21-label' && ($n['props']['text'] ?? null) === 'Synchronisation des commandes');
});

it('shows only the level of the tapped tile, and every level again from the total tile', function () {
    fakeAlertsScreenEndpoints(levels: [
        'incident' => [sampleAlertGroup(['type' => 'sync_failure', 'level' => 'incident', 'label' => 'Échec de synchronisation'])],
        'action' => [sampleAlertGroup()],
    ]);

    $screen = Native::test(Alerts::class)
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-stat-incident' && ($n['on_press'] ?? null) === callbackIdFor("pickTile('incident')"));

    $screen->call('pickTile', 'incident')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-incident')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-action');

    $screen->call('pickTile', 'total')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-action');
});

it('says how many more items a group holds than it lists', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['count' => 13])]]);

    Native::test(Alerts::class)->assertSee('+ 12 autres');
});

it('collapses a group the member muted', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['muted' => true])]]);

    Native::test(Alerts::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-group-order_stuck-shop-uuid-muted')
        ->assertMissingElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-open');
});

it('opens the native screen where an item is handled', function (string $actionUrl, string $screen) {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['items' => [sampleAlertItem(['action_url' => $actionUrl])]])]]);

    Native::test(Alerts::class)
        ->call('openItem', 11)
        ->assertNavigatedTo($screen);
})->with([
    'orders' => ['https://lumexio.tech/orders', '/sales/orders'],
    'revenue' => ['https://lumexio.tech/ca-ventes', '/sales'],
    'restock' => ['https://lumexio.tech/restock', '/stock/restock'],
    'stock' => ['https://lumexio.tech/stock', '/stock'],
    'carts' => ['https://lumexio.tech/analytics/abandoned-carts', '/sales/carts'],
    'churn' => ['https://lumexio.tech/analytics/churn', '/sales/customers'],
    'supplier order' => ['https://lumexio.tech/supplier-orders/9b1f0e64-1c2d-4e5f-8a9b-0c1d2e3f4a5b', '/supplier-orders/9b1f0e64-1c2d-4e5f-8a9b-0c1d2e3f4a5b'],
]);

it('never opens the web app for an item the app has no screen for', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['items' => [sampleAlertItem(['action_url' => 'https://lumexio.tech/seo'])]])]]);

    Native::test(Alerts::class)
        ->call('openItem', 11)
        ->assertNoNavigation();
});

it('snoozes an item for 7 days and refetches', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]]);

    $screen = Native::test(Alerts::class)
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-snooze' && ($n['on_press'] ?? null) === callbackIdFor('snooze(11)'));

    $screen->call('snooze', 11);

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && str_ends_with((string) $request->url(), '/alerts/11/snooze')
        && now()->addDays(6)->lt($request['until'])
        && now()->addDays(8)->gt($request['until']));
    expect(Http::recorded(fn ($request) => $request->method() === 'GET' && isAlertsListRequest($request)))->toHaveCount(2);
});

it('dismisses an item and refetches', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]]);

    $screen = Native::test(Alerts::class)
        ->assertElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-dismiss' && ($n['on_press'] ?? null) === callbackIdFor('dismiss(11)'));

    $screen->call('dismiss', 11);

    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with((string) $request->url(), '/alerts/11/dismiss'));
    expect(Http::recorded(fn ($request) => $request->method() === 'GET' && isAlertsListRequest($request)))->toHaveCount(2);
});

it('hides the snooze and dismiss buttons on items the member cannot manage', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['items' => [sampleAlertItem(['dismissible' => false])]])]]);

    Native::test(Alerts::class)
        ->assertMissingElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-snooze')
        ->assertMissingElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-dismiss');
});

it('shows the estimated impact of the open alerts', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['impact_amount' => 1200.0])]]);

    Native::test(Alerts::class)->assertSee('1 200 € d’impact estimé');
});

it('shows an empty state when nothing is open', function () {
    fakeAlertsScreenEndpoints();

    Native::test(Alerts::class)
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-empty')
        ->assertSee('Rien à traiter, tout tourne');
});

it('shows a generic error instead of crashing on failure', function () {
    fakeAlertsScreenEndpoints(error: 'Erreur serveur');

    Native::test(Alerts::class)
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-error')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-empty');
});

it('is fully accessible', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]]);

    Native::test(Alerts::class)->assertAccessible();
});
