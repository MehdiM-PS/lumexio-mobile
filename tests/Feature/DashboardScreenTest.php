<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\Dashboard;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Events\PushNotification\TokenGenerated;
use Native\Mobile\Facades\Device;
use Native\Mobile\Facades\PushNotifications;
use Native\Mobile\Facades\System;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * Fakes GET /dashboard/summary (the whole Accueil screen) plus /auth/me and /shops, which the
 * shared header still reads for the account and shop sheets. Pass `$overrides` to replace
 * whole summary blocks, e.g. ['metrics' => null] for a member without the revenue page.
 */
function fakeDashboardEndpoints(array $shops = [], ?array $widgets = null, ?array $user = null, ?array $stockStats = null, ?array $goals = null, ?array $insights = null, array $overrides = []): void
{
    $user ??= ['name' => 'Test User', 'email' => 'test@example.test'];
    $shops = $shops ?: [['id' => 'shop-1', 'name' => 'Ma Boutique', 'sync_status' => 'idle', 'sync_error' => null]];
    $hourlyRevenue = array_fill(0, 24, 0.0);
    $hourlyRevenue[9] = 150.0;

    Http::fake([
        '*/dashboard/summary*' => Http::response(array_merge([
            'day' => 'today',
            'date' => today()->toDateString(),
            'user' => $user,
            'shops' => $shops,
            'metrics' => [
                'revenue_today' => 320.5,
                'orders_today' => 4,
                'revenue_period' => 8450.0,
                'orders_period' => 96,
                'avg_order_value' => 88.02,
                'products_count' => 214,
                'low_stock_count' => 6,
                'customers_count' => 312,
            ],
            'widgets' => $widgets ?? [
                'day' => 'today',
                'date' => today()->toDateString(),
                'ca_forecast_percent' => 72.0,
                'ca_forecast_predicted' => 4840.0,
                'avg_cart' => 74.1,
                'avg_cart_comparison' => 75.7,
                'avg_cart_change' => -2.1,
                'new_customers' => 12,
                'week_revenue' => 18300.0,
                'week_trend' => 9.8,
                'ads' => null,
            ],
            'insights' => $insights ?? [
                'synthesis' => 'Journée solide : le CA dépasse lundi dernier de 12 %.',
                'items' => [
                    ['kind' => 'understand', 'tone' => 'positive', 'icon' => 'trend', 'text' => 'Les Bougies progressent de 18 % sur 7 jours.', 'link' => ['type' => 'revenue', 'id' => null]],
                    ['kind' => 'act', 'tone' => 'warning', 'icon' => 'stockout', 'text' => 'Bougie Figuier : rupture prévue dans 4 jours.', 'link' => ['type' => 'product', 'id' => 42]],
                ],
            ],
            'top_products' => [
                ['product_id' => 42, 'name' => 'Bougie Figuier 220 g', 'category' => 'Bougies', 'quantity' => 18, 'revenue' => 540.0],
                ['product_id' => 7, 'name' => 'Diffuseur Cèdre', 'category' => 'Maison', 'quantity' => 12, 'revenue' => 480.0],
            ],
            'status' => ['health_check' => null, 'next_event' => ['name' => 'Black Friday', 'days' => 39], 'last_sync_at' => now()->subMinutes(4)->toIso8601String()],
            'charts' => ['revenue_margin' => ['labels' => ['20/09', '21/09', '22/09'], 'revenue' => [1500.0, 1700.0, 1630.0], 'margin' => [500.0, 600.0, 550.0]], 'stock' => []],
            'stock_depletion' => [
                'stats' => $stockStats ?? ['total_products' => 214, 'out_of_stock' => 1, 'critical' => 3, 'avg_days_until_stockout' => 12, 'total_stock_value' => 45000.0],
                'products' => [],
            ],
            'goals' => $goals ?? [
                ['id' => 1, 'name' => 'CA mensuel', 'metric' => 'revenue', 'kind' => 'recurring', 'period' => 'month', 'target' => 60000,
                    'current_period' => ['period_start' => '2026-10-01', 'period_end' => '2026-10-31', 'target' => 60000, 'is_upcoming' => false, 'actual' => 40820, 'projected' => 61400, 'expected_to_date' => 36600, 'percent' => 68, 'status' => 'on_track']],
            ],
            'restock' => [],
            'alert_stats' => ['incident' => 1, 'action' => 6, 'signal' => 2, 'total' => 9],
            'hourly_revenue' => $hourlyRevenue,
            'revenue_at_risk' => 270.0,
        ], $overrides), 200),
        '*/auth/me*' => Http::response(['user' => $user], 200),
        '*/shops*' => Http::response(['shops' => $shops], 200),
    ]);
}

function isDashboardSummaryRequest($request, string $day): bool
{
    return str_contains((string) $request->url(), '/dashboard/summary') && ($request['day'] ?? null) === $day;
}

it('shows the hero, KPI tiles and the cards from the mockup', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 15:00:00'));
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints();

    Native::visit('/dashboard')
        ->assertHasTab('Accueil')
        ->assertTabActive('Accueil')
        ->assertNavTitle('Accueil')
        ->assertSee('321 €') // revenue_today, rounded
        ->assertSee('72 % atteint')
        ->assertSee('74,10') // panier moyen
        ->assertSee('−2,1 % vs lun. dernier')
        ->assertSee('+9,8 % vs sem. préc.')
        ->assertSee('CA mensuel')
        ->assertSee('En bonne voie')
        ->assertSee('Journée solide')
        ->assertSee('Comprendre')
        ->assertSee('Agir')
        ->assertSee('Point d’attention')
        ->assertSee('Bougie Figuier 220 g')
        ->assertSee('CA sur 30 jours')
        ->assertSee('4 830') // 30-day total
        ->assertSee('Black Friday')
        ->assertSee('dans 39 jours');
});

it('draws the hero bars from the server\'s hourly revenue', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 15:00:00'));
    fakeDashboardEndpoints();

    $hours = Native::test(Dashboard::class)->get('hourlyRevenue');

    expect($hours)->toHaveCount(24)
        ->and($hours[9])->toBe(150.0)
        ->and($hours[10])->toBe(0.0);
});

it('shows the revenue the 7-day ruptures put at risk', function () {
    fakeDashboardEndpoints();

    Native::test(Dashboard::class)
        ->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-revenue-at-risk' && str_starts_with($n['props']['text'] ?? '', '270 € de CA menacé'));
});

it('loads the whole screen in one summary request', function () {
    fakeDashboardEndpoints();

    Native::test(Dashboard::class);

    expect(Http::recorded(fn ($request) => str_contains((string) $request->url(), '/dashboard/'))->count())->toBe(1)
        ->and(Http::recorded(fn ($request) => str_contains((string) $request->url(), '/orders'))->count())->toBe(0);
});

it('caches the open alert count for the header bell', function () {
    fakeDashboardEndpoints();

    Native::test(Dashboard::class);

    expect(LocalState::current()->fresh()->unread_alert_count)->toBe(9);
});

it('opens a product insight on its stock item', function () {
    fakeDashboardEndpoints();

    $screen = Native::test(Dashboard::class);
    $screen->call('openInsight', 'act-0');

    $screen->assertNavigatedTo('/stock/item/product/42');
});

it('serves a second mount within the cache TTL from cache instead of refetching', function () {
    fakeDashboardEndpoints();

    Native::visit('/dashboard');
    $firstMount = Http::recorded()->count();
    Native::visit('/dashboard');

    expect(Http::recorded()->count())->toBe($firstMount);
});

it('refetches data on pull-to-refresh', function () {
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');
    $firstMount = Http::recorded()->count();
    $screen->call('refresh');

    expect(Http::recorded()->count())->toBe($firstMount * 2);
});

it('is fully accessible', function () {
    fakeDashboardEndpoints();

    Native::visit('/dashboard')->assertAccessible();
});

it('shows a generic error instead of crashing when the network is unavailable', function () {
    Http::fake(fn () => throw new ConnectionException('Could not connect'));

    Native::visit('/dashboard')->assertSee('Connexion indisponible');
});

it('shows the sync error message when the current shop failed to sync', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Ma Boutique', 'sync_status' => 'failed', 'sync_error' => 'Failed to fetch customers from module'],
    ]);

    Native::visit('/dashboard')
        ->assertSee('Failed to fetch customers from module')
        ->assertAccessible();
});

it('shows a generic fallback message when the sync failed without a sync_error', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Ma Boutique', 'sync_status' => 'failed', 'sync_error' => null],
    ]);

    Native::visit('/dashboard')->assertSee('synchronisation a échoué');
});

it('shows a syncing banner when the current shop is syncing', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Ma Boutique', 'sync_status' => 'syncing', 'sync_error' => null],
    ]);

    Native::visit('/dashboard')
        ->assertSee('Synchronisation en cours')
        ->assertAccessible();
});

it('shows no sync banner when the current shop is idle', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Ma Boutique', 'sync_status' => 'idle', 'sync_error' => null],
    ]);

    Native::visit('/dashboard')
        ->assertDontSee('synchronisation a échoué')
        ->assertDontSee('Synchronisation en cours');
});

it('shows no sync banner when the current shop is not found in the fetched shops list', function () {
    LocalState::current()->update(['shop_id' => 'shop-missing']);
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Ma Boutique', 'sync_status' => 'failed', 'sync_error' => 'Some error'],
    ]);

    Native::visit('/dashboard')
        ->assertDontSee('synchronisation a échoué')
        ->assertDontSee('Synchronisation en cours')
        ->assertDontSee('Some error');
});

it('defaults to today and requests the summary with day=today when opened at or after 14:00', function () {
    // Mirrors web's DashboardPage::DAY_SWITCH_HOUR heuristic: from 14:00
    // onward, today's figures are complete enough to default to J.
    Carbon::setTestNow(Carbon::parse('2026-08-14 15:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');

    expect($screen->get('dayScope'))->toBe(1);
    Http::assertSent(fn ($request) => isDashboardSummaryRequest($request, 'today'));
});

it('defaults to yesterday and requests the summary with day=yesterday when opened before 14:00', function () {
    // Parity fix: before 14:00 today's figures are too partial to be
    // meaningful, so mobile now defaults to yesterday (J-1), exactly like
    // web's DashboardPage::DAY_SWITCH_HOUR heuristic — a merchant opening
    // the app at 9am must see the same default as on web at the same moment.
    Carbon::setTestNow(Carbon::parse('2026-08-14 09:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');

    expect($screen->get('dayScope'))->toBe(0);
    Http::assertSent(fn ($request) => isDashboardSummaryRequest($request, 'yesterday'));
});

it('switches to yesterday and re-fetches the summary with day=yesterday', function () {
    // Frozen to the afternoon so the default day scope is "today" — otherwise
    // this toggle would be a no-op before 14:00 and the assertions below
    // would pass vacuously without setDayScope() having changed anything.
    Carbon::setTestNow(Carbon::parse('2026-08-14 15:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');
    $screen->call('setDayScope', 0);

    expect($screen->get('dayScope'))->toBe(0);
    Http::assertSent(fn ($request) => isDashboardSummaryRequest($request, 'yesterday'));
});

it('reuses cached responses when switching day scope back and forth, instead of busting the whole cache', function () {
    // Regression guard: setDayScope() used to delegate to refresh(), which
    // bustApiCache()s indiscriminately — busting every endpoint's cache
    // (not just the day-scoped ones) on every toggle tap. Only the
    // day-scoped calls should go out on a switch; everything else replays
    // from cache within the TTL, and toggling back to a day already
    // fetched this session should replay that too.
    Carbon::setTestNow(Carbon::parse('2026-08-14 15:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard'); // day=today

    $mountCalls = Http::recorded()->count();

    $screen->call('setDayScope', 0); // day=yesterday: only the day-scoped calls go out
    $yesterdayCalls = Http::recorded()->count() - $mountCalls;
    expect($yesterdayCalls)->toBe(1); // the summary of the other day

    $screen->call('setDayScope', 1); // back to day=today: already cached from mount
    expect(Http::recorded()->count())->toBe($mountCalls + $yesterdayCalls);
});

it('switches to yesterday when the "Hier" segment of the native segmented control is picked', function () {
    Carbon::setTestNow(Carbon::parse('2026-08-14 15:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');
    $screen->assertElement('button_group', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-day-scope'
        && ($n['props']['options'] ?? null) === ['Hier', 'Aujourd’hui']
        && ($n['props']['value'] ?? null) === 1);

    $screen->changeTab('dashboard-day-scope', 0);

    expect($screen->get('dayScope'))->toBe(0);
    Http::assertSent(fn ($request) => isDashboardSummaryRequest($request, 'yesterday'));
});

it('switches the day when the segmented control reports the picked segment as an index, as Jump does', function () {
    // Before 14:00 the screen opens on yesterday (segment 0).
    Carbon::setTestNow(Carbon::parse('2026-08-14 10:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');
    expect($screen->get('dayScope'))->toBe(0);

    // The Jump app sends a segmented control's change as {"index": n}, not {"value": n}.
    $screen->fireEvent('dashboard-day-scope', 13, ['index' => 1]);

    expect($screen->get('dayScope'))->toBe(1);
    Http::assertSent(fn ($request) => isDashboardSummaryRequest($request, 'today'));
});

it('switches the hero card day label when dayScope changes', function () {
    Carbon::setTestNow(Carbon::parse('2026-08-14 15:00:00'));
    fakeDashboardEndpoints();

    $screen = Native::visit('/dashboard');

    $screen->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-hero-day-label'
        && ($n['props']['text'] ?? null) === 'CA aujourd’hui');

    $screen->call('setDayScope', 0);

    $screen->assertElement('text', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-hero-day-label'
        && ($n['props']['text'] ?? null) === 'CA hier');
});

it('opens and closes the shop switcher sheet, loading shops on open', function () {
    // Shops passed via fakeDashboardEndpoints() itself — Http::fake() stubs
    // are matched in registration order (first matching pattern wins), so a
    // second, separately-registered '*/shops' fake here would never actually
    // override fakeDashboardEndpoints()'s own broader '*/shops*' stub.
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Boutique Principale', 'platform' => 'prestashop', 'revenue_delta_percent' => 12.0],
    ]);

    $screen = Native::test(Dashboard::class);

    // The sheet element is always present in the tree (the partial renders
    // unconditionally); only its `visible` prop tracks $shopSheetOpen. So
    // this asserts the sheet starts CLOSED, before openShopSwitcher() below.
    expect(findNodeByRef($screen->tree(), 'shop-switcher-sheet'))->not->toBeNull();
    expect(findNodeByRef($screen->tree(), 'shop-switcher-sheet')['props']['visible'] ?? null)->toBeFalsy();

    $screen->call('openShopSwitcher');

    expect($screen->get('shopSheetOpen'))->toBeTrue();
    expect($screen->get('switcherShops'))->toHaveCount(1);
    // Distinguishes the switcher's own /shops fetch from refresh()'s
    // separate /shops call (used for the sync-status banner).
    expect($screen->get('switcherShops')[0]['name'])->toBe('Boutique Principale');

    $screen->call('closeShopSwitcher');

    expect($screen->get('shopSheetOpen'))->toBeFalse();
});

it('opens the account sheet and closes the shop sheet if it was open', function () {
    fakeDashboardEndpoints();

    $screen = Native::test(Dashboard::class);
    $screen->call('openShopSwitcher');
    expect($screen->get('shopSheetOpen'))->toBeTrue();

    $screen->call('openAccountSheet');

    expect($screen->get('accountSheetOpen'))->toBeTrue()
        ->and($screen->get('shopSheetOpen'))->toBeFalse();
});

it('selects a shop, updates LocalState, and replaces to the dashboard', function () {
    // Shops passed via fakeDashboardEndpoints() itself — see the comment in
    // the "opens and closes the shop switcher sheet" test above for why a
    // separately-registered '*/shops' fake wouldn't take effect here.
    fakeDashboardEndpoints([
        ['id' => 'shop-2', 'name' => 'Boutique Client A', 'platform' => 'shopify', 'revenue_delta_percent' => 8.2],
    ]);

    $screen = Native::test(Dashboard::class);
    $screen->call('openShopSwitcher');

    $screen->call('selectShop', 'shop-2');

    expect(LocalState::current()->fresh()->shop_id)->toBe('shop-2')
        ->and(LocalState::current()->fresh()->active_shop_name)->toBe('Boutique Client A');
    $screen->assertReplacedWith('/dashboard');
});

it('navigates to alerts via goAlerts', function () {
    fakeDashboardEndpoints();

    $screen = Native::test(Dashboard::class);
    $screen->call('goAlerts');

    $screen->assertNavigatedTo('/alerts');
});

it('loads the current user and computes account name/email/initials', function () {
    // The user fixture goes through fakeDashboardEndpoints()'s own `user`
    // param rather than a second, separately-registered Http::fake() call —
    // Http::fake() stubs are matched in registration order (first matching
    // pattern wins), so a second '*/auth/me' fake here would never actually
    // override fakeDashboardEndpoints()'s own '*/auth/me*' stub.
    fakeDashboardEndpoints(user: ['name' => 'Marie Chevalier', 'email' => 'marie@boutique-principale.fr']);

    $screen = Native::test(Dashboard::class);
    $screen->call('loadCurrentUser');

    expect($screen->instance()->accountName())->toBe('Marie Chevalier')
        ->and($screen->instance()->accountEmail())->toBe('marie@boutique-principale.fr')
        ->and($screen->instance()->accountInitials())->toBe('MC');
});

it('renders the shop switcher sheet with each shop and highlights the active one', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    // Shops passed via fakeDashboardEndpoints() itself — see the comment on
    // the "opens and closes the shop switcher sheet" test above for why a
    // separately-registered '*/shops' fake wouldn't take effect here.
    fakeDashboardEndpoints([
        ['id' => 'shop-1', 'name' => 'Boutique Principale', 'platform' => 'prestashop', 'revenue_delta_percent' => 12.0],
        ['id' => 'shop-2', 'name' => 'Boutique Client A', 'platform' => 'shopify', 'revenue_delta_percent' => -1.4],
    ]);

    $screen = Native::test(Dashboard::class);
    $screen->call('openShopSwitcher');

    $tree = $screen->tree();
    $sheet = findNodeByRef($tree, 'shop-switcher-sheet');

    expect($sheet['props']['visible'] ?? null)->toBeTruthy();
    $row1 = findNodeByRef($tree, 'shop-switcher-row-shop-1');
    $row2 = findNodeByRef($tree, 'shop-switcher-row-shop-2');
    expect($row1)->not->toBeNull();
    expect($row2)->not->toBeNull();

    // "highlights the active one": as in a Settings picker, only the active
    // shop (shop-1, set via LocalState above) carries the checkmark.
    expect(findNodeByRef($tree, 'shop-switcher-row-shop-1-check'))->not->toBeNull();
    expect(findNodeByRef($tree, 'shop-switcher-row-shop-2-check'))->toBeNull();

    expect(findNodeByRef($tree, 'shop-switcher-add-shop'))->toBeNull();
});

it('renders the account sheet with the user name and email', function () {
    // User fixture via fakeDashboardEndpoints()'s own `user` param — see the
    // stub-ordering comment on the "loads the current user" test above.
    fakeDashboardEndpoints(user: ['name' => 'Marie Chevalier', 'email' => 'marie@boutique-principale.fr']);

    $screen = Native::test(Dashboard::class);
    $screen->call('openAccountSheet');

    $tree = $screen->tree();

    expect(findNodeByRef($tree, 'account-sheet')['props']['visible'] ?? null)->toBeTruthy();
    // Asserted on the resolved `text` prop, not just presence — the sheet is
    // always in the tree regardless of `visible`, so an isset()-only check
    // would pass even if Dashboard::refresh() never called loadCurrentUser()
    // and these fields rendered empty.
    expect(findNodeByRef($tree, 'account-sheet-name')['props']['text'] ?? null)->toBe('Marie Chevalier');
    expect(findNodeByRef($tree, 'account-sheet-email')['props']['text'] ?? null)->toBe('marie@boutique-principale.fr');
});

it('no longer shows Stock, Commandes, or Fournisseurs in the account sheet', function () {
    fakeDashboardEndpoints();

    $screen = Native::test(Dashboard::class);
    $screen->call('openAccountSheet');

    $tree = $screen->tree();
    expect(findNodeByRef($tree, 'account-sheet-stock'))->toBeNull();
    expect(findNodeByRef($tree, 'account-sheet-orders'))->toBeNull();
    expect(findNodeByRef($tree, 'account-sheet-suppliers'))->toBeNull();
});

it('navigates to the profile screen from the account sheet', function () {
    fakeDashboardEndpoints();

    $screen = Native::test(Dashboard::class);
    $screen->call('goProfile');

    $screen->assertNavigatedTo('/profile');
});

it('caches the active shop name in LocalState on refresh', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints(shops: [
        ['id' => 'shop-1', 'name' => 'Boutique Principale', 'sync_status' => 'idle', 'sync_error' => null],
    ]);

    Native::test(Dashboard::class);

    expect(LocalState::current()->fresh()->active_shop_name)->toBe('Boutique Principale');
});

it('enrolls for push notifications on mount', function () {
    fakeDashboardEndpoints();
    PushNotifications::shouldReceive('enroll')->once();
    PushNotifications::shouldReceive('getToken')->andReturn(null);

    Native::test(Dashboard::class);
});

it('registers a newly generated push token with the API', function () {
    fakeDashboardEndpoints();
    PushNotifications::shouldReceive('enroll')->once();
    PushNotifications::shouldReceive('getToken')->andReturn(null);
    Device::shouldReceive('getId')->andReturn('device-abc');
    System::shouldReceive('isIos')->andReturn(true);
    System::shouldReceive('isDarkMode')->andReturn(false);
    System::shouldReceive('platform')->andReturn('ios');
    Http::fake(['*/auth/push-token' => Http::response(['message' => 'OK'], 200)]);

    $screen = Native::test(Dashboard::class);
    $screen->emitNative(TokenGenerated::class, ['token' => 'token-123']);

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && str_contains((string) $request->url(), '/auth/push-token')
        && $request['token'] === 'token-123'
        && $request['device_id'] === 'device-abc');
    expect(LocalState::current()->fresh()->push_token)->toBe('token-123');
});

it('does not re-register a push token that has not changed', function () {
    LocalState::current()->update(['push_token' => 'token-123']);
    fakeDashboardEndpoints();
    PushNotifications::shouldReceive('enroll')->once();
    PushNotifications::shouldReceive('getToken')->andReturn(null);

    $screen = Native::test(Dashboard::class);
    $screen->emitNative(TokenGenerated::class, ['token' => 'token-123']);

    Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), '/auth/push-token'));
});

// Tab switches remount Dashboard (see the cache-TTL test above), and a
// TokenGenerated event fired while this screen was off-stack is otherwise
// lost — mount()'s synchronous getToken() read is the recovery path.
it('registers a push token that arrived while the screen was off the stack', function () {
    fakeDashboardEndpoints();
    PushNotifications::shouldReceive('enroll')->once();
    PushNotifications::shouldReceive('getToken')->andReturn('token-recovered');
    Device::shouldReceive('getId')->andReturn('device-abc');
    System::shouldReceive('isIos')->andReturn(true);
    System::shouldReceive('isDarkMode')->andReturn(false);
    System::shouldReceive('platform')->andReturn('ios');
    Http::fake(['*/auth/push-token' => Http::response(['message' => 'OK'], 200)]);

    Native::test(Dashboard::class);

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/auth/push-token')
        && $request['token'] === 'token-recovered');
    expect(LocalState::current()->fresh()->push_token)->toBe('token-recovered');
});

it('hides the revenue blocks from a member whose role cannot read the revenue page', function () {
    fakeDashboardEndpoints(overrides: ['metrics' => null, 'top_products' => null, 'charts' => null, 'hourly_revenue' => null]);

    Native::test(Dashboard::class)
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-hero')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-revenue-30d')
        ->assertMissingElement('column', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-top-products')
        ->assertDontSee('Commandes')
        ->assertSee('Panier moyen');
});

it('hides the stockout tile without the stock pages', function () {
    fakeDashboardEndpoints(overrides: ['stock_depletion' => null, 'revenue_at_risk' => null]);

    Native::test(Dashboard::class)
        ->assertMissingElement('pressable', fn (array $n): bool => ($n['ref'] ?? null) === 'dashboard-stockouts');
});

it('shows the ad spend and profit after ads of the last 7 days when an ad account is connected', function () {
    fakeDashboardEndpoints(widgets: [
        'ca_forecast_percent' => null, 'ca_forecast_predicted' => null, 'avg_cart' => 74.1, 'avg_cart_comparison' => 75.7, 'avg_cart_change' => null,
        'new_customers' => 12, 'week_revenue' => 18300.0, 'week_trend' => 9.8,
        'ads' => ['period_start' => '2026-12-03', 'period_end' => '2026-12-09', 'ad_spend' => 420.0, 'ad_spend_change' => 12.0, 'profit_after_ads' => -35.0, 'profit_after_ads_change' => null],
    ]);

    Native::test(Dashboard::class)
        ->assertSee('Pub · 7 j')
        ->assertSee('420 €')
        ->assertSee('+12,0 % vs 7 j préc.')
        ->assertSee('Profit après pub')
        ->assertSee('-35 €');
});

it('opens the KPI tiles on the Bento lime then coral beats', function () {
    fakeDashboardEndpoints();

    $screen = Native::test(Dashboard::class);

    expect(findNodeByRef($screen->tree(), 'dashboard-kpi-0')['style']['bg_color'] ?? null)->toContain('D4F25C')
        ->and(findNodeByRef($screen->tree(), 'dashboard-kpi-1')['style']['bg_color'] ?? null)->toContain('FF6B4A');
});

it('keeps the shop\'s page permissions fresh from the summary', function () {
    LocalState::current()->update(['shop_id' => 'shop-1']);
    fakeDashboardEndpoints(shops: [
        ['id' => 'shop-1', 'name' => 'Ma Boutique', 'currency' => 'EUR', 'sync_status' => 'idle', 'sync_error' => null, 'permissions' => ['forecasting' => 'none']],
    ]);

    Native::test(Dashboard::class);

    expect(LocalState::current()->fresh()->canRead('forecasting'))->toBeFalse();
});
