<?php

namespace App\NativeComponents\Layouts;

use App\Icons\AndroidOutlined;
use App\Icons\Ios;
use App\Models\LocalState;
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
 */
class TabsLayout extends NativeLayout
{
    public function tabBar(NativeComponent $screen): ?TabBar
    {
        $openRecommendationCount = LocalState::current()->open_recommendation_count;

        $actionsTab = Tab::link('Actions', '/recommendations', ios: Ios::CheckmarkCircle, android: AndroidOutlined::TaskAlt);
        if ($openRecommendationCount > 0) {
            $actionsTab->badge((string) $openRecommendationCount);
        }

        return TabBar::make()
            ->activeColor(theme('primary'))
            ->add(Tab::link('Accueil', '/dashboard', ios: Ios::House, android: AndroidOutlined::Home))
            ->add(Tab::link('Ventes', '/sales', ios: Ios::ChartBar, android: AndroidOutlined::BarChart))
            ->add(Tab::link('Stock', '/stock', ios: Ios::Shippingbox, android: AndroidOutlined::Inventory2))
            ->add(Tab::link('Prévisions', '/forecasts', ios: Ios::ChartLineUptrendXyaxis, android: AndroidOutlined::ShowChart))
            ->add($actionsTab);
    }

    public function usesNativeChrome(): bool
    {
        return true;
    }
}
