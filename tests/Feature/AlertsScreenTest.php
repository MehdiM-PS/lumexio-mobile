<?php

use App\NativeComponents\Screens\Alerts;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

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
        'action_url' => 'https://lumexio.tech/orders?order=1042',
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

it('shows the item counts per level', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]], stats: ['incident' => 2, 'action' => 5, 'signal' => 1, 'total' => 8]);

    Native::test(Alerts::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-stat-total' && ($n['props']['text'] ?? null) === '8')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-stat-incident' && ($n['props']['text'] ?? null) === '2')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-stat-action' && ($n['props']['text'] ?? null) === '5')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-stat-signal' && ($n['props']['text'] ?? null) === '1');
});

it('lists each group under its level with its label, count, shop and items', function () {
    fakeAlertsScreenEndpoints(levels: [
        'incident' => [sampleAlertGroup(['type' => 'sync_failure', 'level' => 'incident', 'label' => 'Échec de synchronisation', 'impact_amount' => null, 'impact_formatted' => null, 'items' => [sampleAlertItem(['id' => 21, 'label' => 'Synchronisation des commandes', 'impact_amount' => null, 'impact_formatted' => null])]])],
        'action' => [sampleAlertGroup()],
    ]);

    Native::test(Alerts::class)
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-incident')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-action')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-signal')
        ->assertSee('Échec de synchronisation')
        ->assertSee('Commande bloquée')
        ->assertSee('Ma Boutique')
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-label' && str_contains($n['props']['text'] ?? '', 'Commande #1042 · 90 €'))
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-21-label' && trim($n['props']['text'] ?? '') === 'Synchronisation des commandes');
});

it('shows only the chosen level when a level chip is tapped', function () {
    fakeAlertsScreenEndpoints(levels: [
        'incident' => [sampleAlertGroup(['type' => 'sync_failure', 'level' => 'incident', 'label' => 'Échec de synchronisation'])],
        'action' => [sampleAlertGroup()],
    ]);

    $screen = Native::test(Alerts::class)
        ->assertElement('chip', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-incident' && ($n['props']['on_change'] ?? null) === callbackIdFor("setLevelFilter('incident')"));

    $screen->call('setLevelFilter', 'incident')
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-incident')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-action');

    $screen->call('setLevelFilter', null)
        ->assertElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-level-section-action');
});

it('says how many more items a group holds than it lists', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['count' => 13])]]);

    Native::test(Alerts::class)->assertSee('+ 12 autres');
});

it('marks a group the member muted', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['muted' => true])]]);

    Native::test(Alerts::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-group-order_stuck-muted');
});

it('snoozes an item for 7 days and refetches', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]]);

    $screen = Native::test(Alerts::class)
        ->assertElement('button', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-snooze' && ($n['props']['on_press'] ?? null) === callbackIdFor('snooze(11)'));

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
        ->assertElement('button', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-dismiss' && ($n['props']['on_press'] ?? null) === callbackIdFor('dismiss(11)'));

    $screen->call('dismiss', 11);

    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with((string) $request->url(), '/alerts/11/dismiss'));
    expect(Http::recorded(fn ($request) => $request->method() === 'GET' && isAlertsListRequest($request)))->toHaveCount(2);
});

it('hides the snooze and dismiss buttons on items the member cannot manage', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['items' => [sampleAlertItem(['dismissible' => false])]])]]);

    Native::test(Alerts::class)
        ->assertMissingElement('button', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-snooze')
        ->assertMissingElement('button', fn (array $n): bool => ($n['ref'] ?? null) === 'alert-11-dismiss');
});

it('shows the estimated impact of the open alerts', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup(['impact_amount' => 1200.0])]]);

    Native::test(Alerts::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-total-impact' && str_contains($n['props']['text'] ?? '', '1 200 €'));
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

it('wraps the entire screen in a refreshable element', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]]);

    $screen = Native::test(Alerts::class);

    expect($screen->tree()['type'])->toBe('refreshable');
    $screen->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'alerts-stat-total');
});

it('is fully accessible', function () {
    fakeAlertsScreenEndpoints(levels: ['action' => [sampleAlertGroup()]]);

    Native::test(Alerts::class)->assertAccessible();
});
