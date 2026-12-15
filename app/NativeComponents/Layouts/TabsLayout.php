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
use Native\Mobile\Icon\Icon;
use Native\Mobile\System;

/**
 * The 5-tab shell from the mockups: Accueil, Ventes, Stock, Prévisions,
 * Actions. The layout itself draws no nav bar: each screen brings its own,
 * an inline `<native:top-bar display-mode="large">` from
 * `native/partials/tab-nav-bar.blade.php` with the shop, alerts and account
 * buttons as toolbar actions. The screen `use`s `HasHeaderChrome` for those
 * callbacks and the shop and account sheets.
 *
 * Sub-screens live under their tab's URL (`/sales/orders`, `/stock/…`) so
 * `TabBar::highlight()`'s longest-prefix match keeps the owning tab active.
 *
 * The tab icons are the web sidebar's own line icons (`resources/icons/
 * tab-*.svg`, from the web app's Navigation::ICONS), shipped as custom
 * icons on both platforms so the two apps share one icon set. The build
 * compiles them into the app; the Jump app can't carry them, so under Jump
 * each tab shows the closest system symbol instead.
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

        $actionsTab = $this->tab('Actions', '/recommendations', 'tab-actions', Ios::Sparkles, AndroidOutlined::TaskAlt);
        if ($openRecommendationCount > 0) {
            $actionsTab->badge((string) $openRecommendationCount);
        }

        $section = self::SECTION_URIS[$screen::class] ?? '';
        $tabUrl = fn (string $root) => str_starts_with($section, $root.'/') ? $section : $root;

        $state = LocalState::current();
        $tabBar = TabBar::make()
            ->activeColor(theme('primary'))
            ->add($this->tab('Accueil', '/dashboard', 'tab-home', Ios::GaugeWithDotsNeedle33percent, AndroidOutlined::Home));

        if ($state->canReadAny(self::SALES_PAGES)) {
            $tabBar->add($this->tab('Ventes', $tabUrl('/sales'), 'tab-sales', Ios::ChartBarXaxis, AndroidOutlined::BarChart));
        }

        if ($state->canReadAny(self::STOCK_PAGES)) {
            $tabBar->add($this->tab('Stock', $tabUrl('/stock'), 'tab-stock', Ios::Square3Layers3d, AndroidOutlined::Inventory2));
        }

        if ($state->canRead('forecasting')) {
            $tabBar->add($this->tab('Prévisions', '/forecasts', 'tab-forecasts', Ios::ChartLineUptrendXyaxis, AndroidOutlined::ShowChart));
        }

        if ($state->canRead('recommendations')) {
            $tabBar->add($actionsTab);
        }

        return $tabBar;
    }

    /** A tab with the web sidebar's icon, or its system stand-ins under Jump. */
    private function tab(string $label, string $url, string $customIcon, Ios $ios, AndroidOutlined $android): Tab
    {
        return System::runningInJump()
            ? Tab::link($label, $url, ios: $ios, android: $android)
            : Tab::link($label, $url, icon: Icon::custom($customIcon));
    }

    public function usesNativeChrome(): bool
    {
        return true;
    }
}
