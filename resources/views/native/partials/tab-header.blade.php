@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Static read: @include'd partials have no `$this` (see dashboard.blade.php).
    $state = \App\Models\LocalState::current();
    $unreadAlertCount = $state->unread_alert_count;
@endphp
{{-- First row of every tab screen, per the mockups: shop pill on the
leading edge, account and alerts buttons trailing. The badge sits on a
47pt box whose 44pt button is anchored bottom-left, so the badge can hang
3pt off the button's corner with positive insets only (`stack` ignores
absolute children, and negative insets aren't portable). --}}
<row ref="header-row" class="w-full items-center justify-between gap-2">
    <pressable ref="header-shop-pill" class="rounded-full bg-theme-surface border border-theme-outline pl-[5] pr-[12] py-[5] shadow-sm" @press="openShopSwitcher" a11y-label="Changer de boutique">
        <row class="items-center gap-2">
            <column class="h-[30] w-[30] items-center justify-center rounded-full bg-theme-primary">
                <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="15" class="text-white" />
            </column>
            <text font="semibold" class="text-sm text-theme-on-surface">{{ $state->active_shop_name ?? 'Choisir une boutique' }}</text>
            <native:icon :ios="Ios::ChevronDown" :android="AndroidOutlined::ExpandMore" :size="14" class="text-theme-on-surface-variant" />
        </row>
    </pressable>
    <row class="items-center gap-2">
        <pressable ref="header-account" class="h-[44] w-[44] items-center justify-center rounded-full border border-theme-outline bg-theme-surface" @press="openAccountSheet" a11y-label="Mon compte">
            <native:icon :ios="Ios::Person" :android="AndroidOutlined::Person" :size="20" class="text-theme-on-surface" />
        </pressable>
        <column class="relative h-[47] w-[47]">
            <pressable ref="header-alerts" class="absolute left-[0] bottom-[0] h-[44] w-[44] items-center justify-center rounded-full border border-theme-outline bg-theme-surface" @press="goAlerts" a11y-label="Alertes, {{ $unreadAlertCount }} non lues">
                <native:icon :ios="Ios::Bell" :android="AndroidOutlined::Notifications" :size="20" class="text-theme-on-surface" />
            </pressable>
            @if ($unreadAlertCount > 0)
                <column ref="header-alerts-badge" class="absolute top-[0] right-[0] h-[18] items-center justify-center rounded-full bg-theme-destructive border-theme-background border-[2] px-[5]">
                    <text font="bold" class="text-[11] text-white">{{ $unreadAlertCount > 99 ? '99+' : $unreadAlertCount }}</text>
                </column>
            @endif
        </column>
    </row>
</row>
