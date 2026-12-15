@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Read once, not once per row: LocalState::current() is a firstOrCreate()
    // query. $this->currentShopId() isn't usable here — @include'd partials
    // render through a static closure with no $this binding.
    $activeShopId = \App\Models\LocalState::current()->shop_id;
@endphp
{{-- A system sheet: iOS draws the title and the close button in the sheet's own bar.
The shops are one inset group, the active one ticked, as in a Settings picker. --}}
<native:bottom-sheet ref="shop-switcher-sheet" :visible="$shopSheetOpen" detents="medium,large" title="Vos boutiques" close-label="Fermer" @dismiss="closeShopSwitcher">
    <native:scroll-view class="w-full h-full">
        <column class="w-full px-4 pt-2 pb-8 gap-2">
            <text class="px-4 text-[13] text-theme-on-surface-variant">{{ count($switcherShops) }} {{ count($switcherShops) > 1 ? 'boutiques connectées' : 'boutique connectée' }}</text>
            @if ($loadingSwitcherShops && $switcherShops === [])
                <row ref="shop-switcher-loading" class="w-full justify-center py-6">
                    <activity-indicator size="small" />
                </row>
            @endif
            @if ($switcherShops !== [])
                <column class="w-full rounded-[22] bg-theme-surface-variant">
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
                            $syncFailed = ($shop['sync_status'] ?? null) === 'failed';
                        @endphp
                        @unless ($loop->first)
                            <column class="h-[1] ml-[68] bg-theme-outline" />
                        @endunless
                        <pressable ref="shop-switcher-row-{{ $shop['id'] }}" class="w-full" @press="selectShop('{{ $shop['id'] }}')" a11y-label="{{ $shop['name'] ?? '' }}{{ $isActive ? ', boutique active' : '' }}">
                            <row class="w-full items-center gap-3 px-4 py-[10]">
                                <column class="h-[40] w-[40] items-center justify-center rounded-[10] {{ $isActive ? 'bg-[#17170F]' : 'bg-theme-surface' }}">
                                    <native:icon :ios="Ios::BoltFill" :android="AndroidOutlined::Bolt" :size="18" class="{{ $isActive ? 'text-[#D4F25C]' : 'text-theme-on-surface' }}" />
                                </column>
                                <column class="flex-1 gap-[2]">
                                    <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $shop['name'] ?? '' }}</text>
                                    <row class="items-center gap-[6]">
                                        <column class="h-[6] w-[6] rounded-full {{ $syncFailed ? 'bg-theme-destructive' : 'bg-theme-success' }}" />
                                        <text class="text-[13] text-theme-on-surface-variant">{{ collect([$platform, $syncFailed ? 'échec de sync' : $syncedAgo])->filter()->implode(' · ') }}</text>
                                    </row>
                                </column>
                                @if ($isActive)
                                    <native:icon ref="shop-switcher-row-{{ $shop['id'] }}-check" :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="17" class="text-theme-on-surface" />
                                @endif
                            </row>
                        </pressable>
                    @endforeach
                </column>
            @endif
        </column>
    </native:scroll-view>
</native:bottom-sheet>
