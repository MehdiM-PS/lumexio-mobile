@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $accountMenu = [
        ['ref' => 'account-sheet-profile', 'label' => 'Compte', 'press' => 'goProfile', 'ios' => Ios::PersonCropCircle, 'android' => AndroidOutlined::Person],
        ['ref' => 'account-sheet-security', 'label' => 'Sécurité', 'press' => 'goSecurity', 'ios' => Ios::LockCircle, 'android' => AndroidOutlined::Lock],
        ['ref' => 'account-sheet-notifications', 'label' => 'Notifications', 'press' => 'goAlerts', 'ios' => Ios::BellCircle, 'android' => AndroidOutlined::Notifications],
        ['ref' => 'account-sheet-shops', 'label' => 'Boutiques', 'press' => 'openShopSwitcher', 'ios' => Ios::Building2, 'android' => AndroidOutlined::Domain],
        ['ref' => 'account-sheet-subscription', 'label' => 'Abonnement', 'press' => 'goSubscription', 'ios' => Ios::Creditcard, 'android' => AndroidOutlined::CreditCard],
    ];
@endphp
<native:bottom-sheet ref="account-sheet" :visible="$accountSheetOpen" detents="0.62,large" @dismiss="closeAccountSheet">
    <column class="w-full px-5 pt-[28] pb-[36]">
        <row class="w-full items-center gap-[14] pb-4">
            <column class="h-[52] w-[52] items-center justify-center rounded-full bg-theme-primary-tint">
                <text font="bold" class="text-lg text-theme-primary-fg">{{ $accountInitials }}</text>
            </column>
            <column class="flex-1 gap-0">
                <text ref="account-sheet-name" font="semibold" class="text-[17] text-theme-on-surface">{{ $accountName }}</text>
                <text ref="account-sheet-email" class="text-[13] text-theme-on-surface-variant">{{ $accountEmail }}</text>
            </column>
            @if (filled($accountPlan))
                <column class="rounded-md bg-theme-primary-soft px-2 py-[2]">
                    <text ref="account-sheet-plan" font="semibold" class="text-xs text-theme-primary-fg">{{ $accountPlan }}</text>
                </column>
            @endif
        </row>
        <column class="w-full h-[1] bg-theme-outline" />

        <column class="w-full mt-2">
            @foreach ($accountMenu as $item)
                <pressable ref="{{ $item['ref'] }}" class="w-full rounded-xl py-3" @press="{{ $item['press'] }}">
                    <row class="w-full items-center gap-[14]">
                        <column class="h-[36] w-[36] items-center justify-center rounded-[10] bg-theme-surface-variant">
                            <native:icon :ios="$item['ios']" :android="$item['android']" :size="18" class="text-theme-ink-muted" />
                        </column>
                        <text font="medium" class="flex-1 text-[15] text-theme-on-surface">{{ $item['label'] }}</text>
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="16" class="text-theme-on-surface-variant" />
                    </row>
                </pressable>
            @endforeach
        </column>

        <pressable ref="account-sheet-logout" class="w-full h-[50] mt-[14] items-center justify-center rounded-[14] bg-theme-danger-soft" @press="logout">
            <row class="items-center gap-2">
                <native:icon :ios="Ios::RectanglePortraitAndArrowRight" :android="AndroidOutlined::Logout" :size="18" class="text-theme-danger-fg" />
                <text font="semibold" class="text-[15] text-theme-danger-fg">Déconnexion</text>
            </row>
        </pressable>
    </column>
</native:bottom-sheet>
