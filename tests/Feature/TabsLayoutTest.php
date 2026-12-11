<?php

use App\Models\LocalState;
use App\NativeComponents\Layouts\TabsLayout;
use App\NativeComponents\Screens\Dashboard;
use App\NativeComponents\Screens\Orders;
use App\NativeComponents\Screens\Sales;
use App\NativeComponents\Screens\SupplierOrders;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Platform;
use Native\Mobile\Testing\Native;

/**
 * Mirrors DashboardScreenTest's fixture shapes (Dashboard::refresh() hits
 * all of these) rather than reusing that file's global helper, so this
 * test file's fixtures don't silently depend on another test file having
 * been loaded first.
 */
function fakeTabsLayoutEndpoints(): void
{
    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/dashboard/metrics*' => Http::response(['metrics' => [
            'revenue_today' => 0, 'orders_today' => 0, 'revenue_period' => 0, 'orders_period' => 0,
            'avg_order_value' => 0, 'products_count' => 0, 'low_stock_count' => 0, 'customers_count' => 0,
        ]], 200),
        '*/dashboard/widgets*' => Http::response(['widgets' => null], 200),
        '*/dashboard/*' => Http::response([], 200),
        '*/stock-depletion*' => Http::response(['stats' => [], 'products' => []], 200),
        '*/restock*' => Http::response(['suggestions' => []], 200),
        '*/alerts*' => Http::response(['stats' => ['unread' => 0]], 200),
        '*/orders*' => Http::response(['orders' => []], 200),
        '*/shops*' => Http::response(['shops' => []], 200),
    ]);
}

it('declares the mockup\'s 5 tabs in order with the correct routes and labels', function () {
    fakeTabsLayoutEndpoints();
    $screen = Native::test(Dashboard::class);

    $items = (new TabsLayout)->tabBar($screen->instance())->tabElements();

    expect($items)->toHaveCount(5);

    $expected = [
        ['label' => 'Accueil', 'url' => '/dashboard'],
        ['label' => 'Ventes', 'url' => '/sales'],
        ['label' => 'Stock', 'url' => '/stock'],
        ['label' => 'Prévisions', 'url' => '/forecasts'],
        ['label' => 'Actions', 'url' => '/recommendations'],
    ];

    foreach ($expected as $i => $tab) {
        $props = $items[$i]->getResolvedProps(new CallbackRegistry);

        expect($items[$i]->getUrl())->toBe($tab['url']);
        expect($props['label'] ?? null)->toBe($tab['label']);
    }
});

it('resolves platform icons for every tab', function () {
    fakeTabsLayoutEndpoints();
    $screen = Native::test(Dashboard::class);
    $registry = new CallbackRegistry;

    try {
        Platform::set('ios');
        $icons = collect((new TabsLayout)->tabBar($screen->instance())->tabElements())
            ->map(fn ($item) => $item->getResolvedProps($registry)['icon'] ?? null)
            ->all();
        expect($icons)->toBe(['gauge.with.dots.needle.33percent', 'chart.bar.xaxis', 'square.3.layers.3d', 'chart.line.uptrend.xyaxis', 'sparkles']);

        Platform::set('android');
        $icons = collect((new TabsLayout)->tabBar($screen->instance())->tabElements())
            ->map(fn ($item) => $item->getResolvedProps($registry)['icon'] ?? null)
            ->all();
        expect($icons)->toBe(['home', 'bar_chart', 'inventory_2', 'show_chart', 'task_alt']);
    } finally {
        Platform::set(null);
    }
});

it('draws no native nav bar: the header row lives in the screen content', function () {
    fakeTabsLayoutEndpoints();
    LocalState::current()->update(['active_shop_name' => 'Boutique Principale']);
    $screen = Native::test(Dashboard::class, layout: TabsLayout::class);

    expect((new TabsLayout)->navBar($screen->instance()))->toBeNull();
    $screen->assertSee('Boutique Principale');

    $tree = $screen->tree();
    expect(findNodeByRef($tree, 'header-shop-pill')['on_press'] ?? null)->toBe(callbackIdFor('openShopSwitcher'));
    expect(findNodeByRef($tree, 'header-account')['on_press'] ?? null)->toBe(callbackIdFor('openAccountSheet'));
    expect(findNodeByRef($tree, 'header-alerts')['on_press'] ?? null)->toBe(callbackIdFor('goAlerts'));
});

it('shows the unread alert count on the header bell', function () {
    Http::fake(['*/dashboard/summary*' => Http::response(['alert_stats' => ['incident' => 1, 'action' => 2, 'signal' => 0, 'total' => 3]], 200)]);
    fakeTabsLayoutEndpoints();

    $screen = Native::test(Dashboard::class, layout: TabsLayout::class);

    expect(findNodeByRef($screen->tree(), 'header-alerts-badge'))->not->toBeNull();
});

it('shows the open recommendation count as a badge on the Actions tab', function () {
    fakeTabsLayoutEndpoints();
    LocalState::current()->update(['open_recommendation_count' => 2]);
    $screen = Native::test(Dashboard::class);

    $props = (new TabsLayout)->tabBar($screen->instance())->tabElements()[4]->getResolvedProps(new CallbackRegistry);

    expect($props['badge'] ?? null)->toBe('2');
});

it('shows no badge on the Actions tab without open recommendations', function () {
    fakeTabsLayoutEndpoints();
    $screen = Native::test(Dashboard::class);

    $props = (new TabsLayout)->tabBar($screen->instance())->tabElements()[4]->getResolvedProps(new CallbackRegistry);

    expect($props['badge'] ?? null)->toBeNull();
});

it('roots the owning tab at the shown section so iOS draws it', function (string $screen, int $tab, string $url) {
    $items = (new TabsLayout)->tabBar(new $screen)->tabElements();

    expect($items[$tab]->getUrl())->toBe($url)
        ->and($items[$tab === 1 ? 2 : 1]->getUrl())->toBe($tab === 1 ? '/stock' : '/sales');
})->with([
    'Ventes › Commandes' => [Orders::class, 1, '/sales/orders'],
    'Stock › Commandes fournisseurs' => [SupplierOrders::class, 2, '/stock/supplier-orders'],
    'Ventes root' => [Sales::class, 1, '/sales'],
]);

it('hides the tabs of pages the member\'s shop role cannot read', function () {
    fakeTabsLayoutEndpoints();
    LocalState::current()->update(['shop_permissions' => [
        'revenue' => 'none', 'orders' => 'none', 'customer_segments' => 'none', 'abandoned_carts' => 'none', 'goals' => 'none', 'acquisition' => 'none',
        'stock' => 'read', 'forecasting' => 'none', 'recommendations' => 'edit',
    ]]);
    $screen = Native::test(Dashboard::class);

    $labels = collect((new TabsLayout)->tabBar($screen->instance())->tabElements())
        ->map(fn ($tab) => $tab->getResolvedProps(new CallbackRegistry)['label'] ?? null)
        ->all();

    expect($labels)->toBe(['Accueil', 'Stock', 'Actions']);
});

it('keeps the Ventes tab while the member can read any sales page', function () {
    fakeTabsLayoutEndpoints();
    LocalState::current()->update(['shop_permissions' => ['revenue' => 'none', 'orders' => 'read']]);
    $screen = Native::test(Dashboard::class);

    expect((new TabsLayout)->tabBar($screen->instance())->tabElements())->toHaveCount(5);
});
