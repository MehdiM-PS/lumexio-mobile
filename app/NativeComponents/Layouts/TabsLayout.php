<?php

namespace App\NativeComponents\Layouts;

use App\Icons\AndroidOutlined;
use App\Icons\Ios;
use App\Models\LocalState;
use App\NativeComponents\Screens\AbandonedCarts;
use App\NativeComponents\Screens\Acquisition;
use App\NativeComponents\Screens\Customers;
use App\NativeComponents\Screens\Goals;
use App\NativeComponents\Screens\Orders;
use App\NativeComponents\Screens\Restock;
use App\NativeComponents\Screens\StockTrends;
use App\NativeComponents\Screens\SupplierOrders;
use App\NativeComponents\Screens\Suppliers;
use Native\Mobile\Edge\Layouts\Builders\Tab;
use Native\Mobile\Edge\Layouts\Builders\TabBar;
use Native\Mobile\Edge\Layouts\NativeLayout;
use Native\Mobile\Edge\NativeComponent;

/**
 * The 5-tab shell from the mockups: Accueil, Ventes, Stock, Prévisions,
 * Actions. There's no native nav bar — the mockups draw the shop pill and
 * the account/alerts buttons as the first row of each screen's scrolling
 * content (`native/partials/tab-header.blade.php`), so every screen in the
 * group renders that partial itself and `use`s `HasHeaderChrome` for its
 * callbacks.
 *
 * Sub-screens live under their tab's URL (`/sales/orders`, `/stock/…`) so
 * `TabBar::highlight()`'s longest-prefix match keeps the owning tab active.
 *
 * iOS 26's Liquid Glass tab bar forces every SF Symbol to its `.fill`
 * variant, so the iOS icons are symbols that HAVE no fill variant — they
 * stay line-drawn, a lighter set than the filled defaults.
 *
 * With no nav bar, iOS only ever draws a tab's ROOT (its URL); a sub-route
 * is cached as a pushed level that never shows. So while a section screen
 * is displayed, its tab's URL becomes that section's URI and iOS roots the
 * tab there instead.
 */
class TabsLayout extends NativeLayout
{
    /** @var array<class-string, string> Section screens (not tab roots) → their route. */
    private const SECTION_URIS = [
        Orders::class => '/sales/orders',
        Customers::class => '/sales/customers',
        AbandonedCarts::class => '/sales/carts',
        Goals::class => '/sales/goals',
        Acquisition::class => '/sales/acquisition',
        Restock::class => '/stock/restock',
        SupplierOrders::class => '/stock/supplier-orders',
        StockTrends::class => '/stock/trends',
        Suppliers::class => '/stock/suppliers',
    ];

    /** Web page permissions behind the Ventes tab: shown when the member can open any of them. */
    public const SALES_PAGES = ['revenue', 'orders', 'customer_segments', 'abandoned_carts', 'goals', 'acquisition'];

    /** Web page permissions behind the Stock tab. */
    public const STOCK_PAGES = ['stock', 'restock', 'supplier_orders', 'suppliers', 'stock_depletion'];

    public function tabBar(NativeComponent $screen): ?TabBar
    {
        $openRecommendationCount = LocalState::current()->open_recommendation_count;

        $actionsTab = Tab::link('Actions', '/recommendations', ios: Ios::Sparkles, android: AndroidOutlined::TaskAlt);
        if ($openRecommendationCount > 0) {
            $actionsTab->badge((string) $openRecommendationCount);
        }

        $section = self::SECTION_URIS[$screen::class] ?? '';
        $tabUrl = fn (string $root) => str_starts_with($section, $root.'/') ? $section : $root;

        $state = LocalState::current();
        $tabBar = TabBar::make()
            ->activeColor(theme('primary'))
            ->add(Tab::link('Accueil', '/dashboard', ios: Ios::GaugeWithDotsNeedle33percent, android: AndroidOutlined::Home));

        if ($state->canReadAny(self::SALES_PAGES)) {
            $tabBar->add(Tab::link('Ventes', $tabUrl('/sales'), ios: Ios::ChartBarXaxis, android: AndroidOutlined::BarChart));
        }

        if ($state->canReadAny(self::STOCK_PAGES)) {
            $tabBar->add(Tab::link('Stock', $tabUrl('/stock'), ios: Ios::Square3Layers3d, android: AndroidOutlined::Inventory2));
        }

        if ($state->canRead('forecasting')) {
            $tabBar->add(Tab::link('Prévisions', '/forecasts', ios: Ios::ChartLineUptrendXyaxis, android: AndroidOutlined::ShowChart));
        }

        if ($state->canRead('recommendations')) {
            $tabBar->add($actionsTab);
        }

        return $tabBar;
    }

    public function usesNativeChrome(): bool
    {
        return true;
    }
}
