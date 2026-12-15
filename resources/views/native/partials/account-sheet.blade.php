@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $accountMenu = [
        ['ref' => 'account-sheet-profile', 'label' => 'Compte', 'press' => 'goProfile', 'ios' => Ios::PersonFill, 'android' => AndroidOutlined::Person],
        ['ref' => 'account-sheet-security', 'label' => 'Sécurité', 'press' => 'goSecurity', 'ios' => Ios::LockFill, 'android' => AndroidOutlined::Lock],
        ['ref' => 'account-sheet-notifications', 'label' => 'Notifications', 'press' => 'goAlerts', 'ios' => Ios::BellFill, 'android' => AndroidOutlined::Notifications],
        ['ref' => 'account-sheet-shops', 'label' => 'Boutiques', 'press' => 'openShopSwitcher', 'ios' => Ios::StorefrontFill, 'android' => AndroidOutlined::Storefront],
        ['ref' => 'account-sheet-subscription', 'label' => 'Abonnement', 'press' => 'goSubscription', 'ios' => Ios::CreditcardFill, 'android' => AndroidOutlined::CreditCard],
    ];
@endphp
{{-- Laid out like the top of the Settings app: the person's card, one inset group of
destinations with their glyph tiles (Bento ink with a lime glyph), and sign-out alone in
its own group at the bottom, in red. --}}
<native:bottom-sheet ref="account-sheet" :visible="$accountSheetOpen" detents="0.7,large" title="Mon compte" close-label="Fermer" @dismiss="closeAccountSheet">
    <native:scroll-view class="w-full h-full">
        <column class="w-full px-4 pt-2 pb-8 gap-5">
            <row class="w-full items-center gap-[14] rounded-[22] bg-theme-surface-variant p-4">
                <column class="h-[56] w-[56] items-center justify-center rounded-full bg-[#D4F25C]">
                    <text font="display" class="text-[20] text-[#17170F]">{{ $accountInitials }}</text>
                </column>
                <column class="flex-1 gap-[2]">
                    <text ref="account-sheet-name" font="semibold" class="text-[18] text-theme-on-surface" :max-lines="1">{{ $accountName }}</text>
                    <text ref="account-sheet-email" class="text-[14] text-theme-on-surface-variant" :max-lines="1">{{ $accountEmail }}</text>
                </column>
                @if (filled($accountPlan))
                    <column class="rounded-full bg-[#17170F] px-[10] py-[3]">
                        <text ref="account-sheet-plan" font="bold" class="text-[12] text-[#D4F25C]">{{ $accountPlan }}</text>
                    </column>
                @endif
            </row>

            <column class="w-full rounded-[22] bg-theme-surface-variant">
                @foreach ($accountMenu as $item)
                    @unless ($loop->first)
                        <column class="h-[1] ml-[58] bg-theme-outline" />
                    @endunless
                    <pressable ref="{{ $item['ref'] }}" class="w-full" @press="{{ $item['press'] }}" a11y-label="{{ $item['label'] }}">
                        <row class="w-full items-center gap-[14] px-4 py-[11]">
                            <column class="h-[30] w-[30] items-center justify-center rounded-[8] bg-[#17170F]">
                                <native:icon :ios="$item['ios']" :android="$item['android']" :size="15" class="text-[#D4F25C]" />
                            </column>
                            <text class="flex-1 text-[16] text-theme-on-surface">{{ $item['label'] }}</text>
                            <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                        </row>
                    </pressable>
                @endforeach
            </column>

            <pressable ref="account-sheet-logout" class="w-full h-[50] items-center justify-center rounded-[22] bg-theme-surface-variant" @press="logout" a11y-label="Déconnexion">
                <text font="semibold" class="text-[16] text-theme-destructive">Déconnexion</text>
            </pressable>
        </column>
    </native:scroll-view>
</native:bottom-sheet>
