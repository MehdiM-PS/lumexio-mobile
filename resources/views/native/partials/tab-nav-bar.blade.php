@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Static read: @include'd partials have no `$this` (see dashboard.blade.php).
    $tabState = \App\Models\LocalState::current();
    $unreadAlertCount = $tabState->unread_alert_count;
@endphp
{{-- The system navigation bar of a tab screen: a large title that collapses on scroll,
a subtitle (the active shop unless the screen passes its own), and the shop, alerts and
account buttons as toolbar items. Include it at the top level of the view, outside the
scrolling content. The host screen `use`s HasHeaderChrome for the callbacks.
Params: $title, $subtitle (optional). --}}
<native:top-bar :title="$title" :subtitle="$subtitle ?? ($tabState->active_shop_name ?? 'Aucune boutique')" display-mode="large">
    @if (filled($addAction ?? null))
        {{-- The screen's create action, a "+" leading the bar as in Reminders or Calendar. --}}
        <native:top-bar-action id="add" :label="$addLabel" :ios-icon="Ios::Plus" :android-icon="AndroidOutlined::Add" @tap="{{ $addAction }}" />
    @endif
    <native:top-bar-action id="shop" label="Changer de boutique" :ios-icon="Ios::Storefront" :android-icon="AndroidOutlined::Storefront" @tap="openShopSwitcher" />
    <native:top-bar-action id="alerts" :label="$unreadAlertCount > 0 ? 'Alertes, '.$unreadAlertCount.' non lues' : 'Alertes'"
        :ios-icon="$unreadAlertCount > 0 ? Ios::BellBadge : Ios::Bell"
        :android-icon="$unreadAlertCount > 0 ? AndroidOutlined::NotificationsActive : AndroidOutlined::Notifications"
        @tap="goAlerts" />
    <native:top-bar-action id="account" label="Mon compte" :ios-icon="Ios::PersonCropCircle" :android-icon="AndroidOutlined::AccountCircle" @tap="openAccountSheet" />
</native:top-bar>
