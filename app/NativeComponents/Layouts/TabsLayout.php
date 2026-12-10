<?php

namespace App\NativeComponents\Layouts;

use App\Models\LocalState;
use Native\Mobile\Edge\Layouts\Builders\Tab;
use Native\Mobile\Edge\Layouts\Builders\TabBar;
use Native\Mobile\Edge\Layouts\NativeLayout;
use Native\Mobile\Edge\NativeComponent;

class TabsLayout extends NativeLayout
{
    /**
     * Tabs after the dashboard, each with the shop page the member must be able to read
     * (ShopResource `permissions`), so a role without a page does not get a tab that only
     * answers 403.
     *
     * @var list<array{label: string, url: string, icon: string, page: string}>
     */
    private const PAGE_TABS = [
        ['label' => 'Stock', 'url' => '/stock', 'icon' => 'shippingbox', 'page' => 'stock'],
        ['label' => 'Commandes', 'url' => '/orders', 'icon' => 'bag', 'page' => 'orders'],
        ['label' => 'Recommandations', 'url' => '/recommendations', 'icon' => 'lightbulb', 'page' => 'recommendations'],
        ['label' => 'Alertes', 'url' => '/alerts', 'icon' => 'bell', 'page' => 'alerts'],
    ];

    public function tabBar(NativeComponent $screen): ?TabBar
    {
        $state = LocalState::current();

        $tabBar = TabBar::make()
            ->activeColor(theme('primary'))
            ->add(Tab::link('Dashboard', '/dashboard', icon: 'home'));

        foreach (self::PAGE_TABS as $tab) {
            if ($state->canRead($tab['page'])) {
                $tabBar->add(Tab::link($tab['label'], $tab['url'], icon: $tab['icon']));
            }
        }

        return $tabBar;
    }

    public function usesNativeChrome(): bool
    {
        return true;
    }
}
