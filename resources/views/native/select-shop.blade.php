@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
<native:top-bar title="Boutiques" :subtitle="'Bienvenue'.($firstName ? ' '.$firstName : '')" display-mode="large" />

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">Choisissez une boutique. Vous pourrez en changer à tout moment depuis la barre du haut.</text>

        @if ($lastApiError)
            <row ref="shops-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @if ($loading && count($shops) === 0)
            <column ref="shops-loading" class="w-full items-center py-10">
                <activity-indicator size="large" />
            </column>
        @elseif (count($shops) === 0 && ! $lastApiError)
            <column ref="shops-empty" class="w-full items-center gap-3 rounded-[22] bg-theme-surface px-5 py-10">
                <column class="h-[56] w-[56] items-center justify-center rounded-full bg-theme-surface-variant">
                    <native:icon :ios="Ios::Bag" :android="AndroidOutlined::ShoppingBag" :size="24" class="text-theme-on-surface-variant" />
                </column>
                <text font="display" class="text-[20] tracking-tight text-theme-on-surface">Aucune boutique</text>
                <text class="text-center text-[15] text-theme-on-surface-variant">Aucune boutique accessible avec ce compte.</text>
                <pressable ref="shops-retry" class="h-[44] mt-1 px-5 items-center justify-center rounded-full bg-theme-primary" @press="retry">
                    <text font="semibold" class="text-[16] text-theme-on-primary">Réessayer</text>
                </pressable>
            </column>
        @endif

        @if (count($shops) > 0)
            <column class="w-full rounded-[22] bg-theme-surface">
                @foreach ($shops as $shop)
                    @unless ($loop->first)
                        <column class="h-[1] ml-[70] bg-theme-outline" />
                    @endunless
                    <pressable ref="shop-{{ $shop['id'] }}" class="w-full" @press="select('{{ $shop['id'] }}')" a11y-label="{{ $shop['name'] }}">
                        <row class="w-full items-center gap-3 px-4 py-3">
                            <column class="h-[42] w-[42] items-center justify-center rounded-[12] bg-[#17170F]">
                                <native:icon :ios="Ios::BoltFill" :android="AndroidOutlined::Bolt" :size="20" class="text-[#D4F25C]" />
                            </column>
                            <column class="flex-1 gap-[2]">
                                <text font="medium" class="text-[16] text-theme-on-surface">{{ $shop['name'] }}</text>
                                <text class="text-[13] text-theme-on-surface-variant">{{ collect([$shop['domain'] ?? null, filled($shop['platform'] ?? null) ? $this->platformLabel($shop['platform']) : null])->filter()->implode(' · ') }}</text>
                            </column>
                            <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                        </row>
                    </pressable>
                @endforeach
            </column>
        @endif
    </column>
</refreshable>
