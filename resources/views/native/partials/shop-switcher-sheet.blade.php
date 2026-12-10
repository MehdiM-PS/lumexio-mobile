@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Read once, not once per row: LocalState::current() is a firstOrCreate()
    // query. $this->currentShopId() isn't usable here — @include'd partials
    // render through a static closure with no $this binding.
    $activeShopId = \App\Models\LocalState::current()->shop_id;
@endphp
<native:bottom-sheet ref="shop-switcher-sheet" :visible="$shopSheetOpen" detents="medium,large" @dismiss="closeShopSwitcher">
    <column class="w-full h-full px-5 pt-[28] pb-[36]">
        <row class="w-full items-end justify-between">
            <text font="serif" class="text-[28] leading-[1.1] text-theme-on-surface">Vos boutiques</text>
            <text class="text-xs text-theme-on-surface-variant">{{ count($switcherShops) }} {{ count($switcherShops) > 1 ? 'connectées' : 'connectée' }}</text>
        </row>
        <native:scroll-view class="w-full flex-1 mt-4">
            <column class="w-full gap-2">
                @foreach ($switcherShops as $shop)
                    @php
                        $isActive = ($shop['id'] ?? null) === $activeShopId;
                        $platform = match ($shop['platform'] ?? null) {
                            'prestashop' => 'PrestaShop',
                            'shopify' => 'Shopify',
                            default => ucfirst((string) ($shop['platform'] ?? '')),
                        };
                        $syncedAgo = filled($shop['last_sync_at'] ?? null)
                            ? 'sync '.\Carbon\Carbon::parse($shop['last_sync_at'])->diffForHumans(['short' => true])
                            : null;
                    @endphp
                    <pressable
                        ref="shop-switcher-row-{{ $shop['id'] }}"
                        class="w-full rounded-[14] p-3 {{ $isActive ? 'bg-theme-primary-soft border-theme-primary' : 'bg-theme-surface border-theme-outline' }} border-[1.5]"
                        @press="selectShop('{{ $shop['id'] }}')"
                    >
                        <row class="w-full items-center gap-3">
                            <column class="h-[40] w-[40] items-center justify-center rounded-xl bg-theme-primary">
                                <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="20" class="text-theme-on-primary" />
                            </column>
                            <column class="flex-1 gap-[2]">
                                <text font="semibold" class="text-[15] text-theme-on-surface">{{ $shop['name'] ?? '' }}</text>
                                <row class="items-center gap-[6]">
                                    <column class="h-[6] w-[6] rounded-full {{ ($shop['sync_status'] ?? null) === 'failed' ? 'bg-theme-destructive' : 'bg-theme-success' }}" />
                                    <text class="text-xs text-theme-on-surface-variant">{{ collect([$platform, $syncedAgo])->filter()->implode(' · ') }}</text>
                                </row>
                            </column>
                            @if ($isActive)
                                <column ref="shop-switcher-row-{{ $shop['id'] }}-check" class="h-[24] w-[24] items-center justify-center rounded-full bg-theme-primary">
                                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="14" class="text-theme-on-primary" />
                                </column>
                            @endif
                        </row>
                    </pressable>
                @endforeach
            </column>
        </native:scroll-view>
    </column>
</native:bottom-sheet>
