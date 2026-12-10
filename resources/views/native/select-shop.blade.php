@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
<refreshable fill @refresh="refresh">
    <column class="w-full safe-area px-6 pt-[24] pb-8 gap-2">
        <text font="semibold" class="text-xs uppercase tracking-widest text-theme-primary">Bienvenue{{ $firstName ? ' '.$firstName : '' }}</text>
        <column class="w-full">
            <text font="serif" class="text-[40] leading-[1.05] tracking-tight text-theme-on-background">Choisissez</text>
            <text font="serif-italic" class="text-[40] leading-[1.05] tracking-tight text-theme-primary">une boutique.</text>
        </column>
        <text class="mt-1 mb-5 text-[15] leading-[22px] text-theme-ink-muted">Vous pourrez en changer à tout moment depuis l'en-tête.</text>

        @if ($lastApiError)
            <row ref="shops-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @if (count($shops) === 0 && ! $lastApiError)
            <column ref="shops-empty" class="w-full items-center gap-3 rounded-3xl bg-theme-surface border border-theme-card-line px-5 py-10">
                <column class="h-[56] w-[56] items-center justify-center rounded-full bg-theme-surface-variant">
                    <native:icon :ios="Ios::Bag" :android="AndroidOutlined::ShoppingBag" :size="24" class="text-theme-on-surface-variant" />
                </column>
                <text font="semibold" class="text-base text-theme-on-surface">Aucune boutique</text>
                <text class="text-center text-sm text-theme-ink-muted">Aucune boutique accessible avec ce compte.</text>
                <pressable ref="shops-retry" class="h-[44] mt-1 px-5 items-center justify-center rounded-full bg-theme-primary" @press="retry">
                    <text font="semibold" class="text-sm text-theme-on-primary">Réessayer</text>
                </pressable>
            </column>
        @endif

        <column class="w-full gap-3">
            @foreach ($shops as $shop)
                <pressable ref="shop-{{ $shop['id'] }}" class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-4" @press="select('{{ $shop['id'] }}')">
                    <row class="w-full items-center gap-[14]">
                        <column class="h-[48] w-[48] items-center justify-center rounded-[14] bg-theme-primary">
                            <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="22" class="text-theme-on-primary" />
                        </column>
                        <column class="flex-1 gap-[2]">
                            <text font="semibold" class="text-base text-theme-on-surface">{{ $shop['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant">{{ $shop['domain'] ?? '' }}</text>
                        </column>
                        @if (filled($shop['platform'] ?? null))
                            <column class="rounded-md bg-theme-surface-variant px-2 py-[2]">
                                <text font="semibold" class="text-xs text-theme-ink-muted">{{ $this->platformLabel($shop['platform']) }}</text>
                            </column>
                        @endif
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="18" class="text-theme-on-surface-variant" />
                    </row>
                </pressable>
            @endforeach
        </column>

        <row class="w-full mt-6 items-center justify-center gap-[6]">
            <native:icon :ios="Ios::ArrowDown" :android="AndroidOutlined::ArrowDownward" :size="14" class="text-theme-on-surface-variant" />
            <text class="text-xs text-theme-on-surface-variant">Tirez vers le bas pour actualiser</text>
        </row>
    </column>
</refreshable>
