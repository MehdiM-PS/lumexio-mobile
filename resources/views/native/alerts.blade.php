@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Alerts')
@use('App\Support\Money')
@php
    $typeIcons = [
        'sync_failure' => [Ios::ArrowTriangle2Circlepath, AndroidOutlined::Sync],
        'sync_partial' => [Ios::ArrowTriangle2Circlepath, AndroidOutlined::Sync],
        'orders_silence' => [Ios::ExclamationmarkTriangle, AndroidOutlined::Warning],
        'ad_connection_expired' => [Ios::ExclamationmarkTriangle, AndroidOutlined::Warning],
        'ads_burning' => [Ios::EurosignCircle, AndroidOutlined::EuroSymbol],
        'billing_failed' => [Ios::Creditcard, AndroidOutlined::CreditCard],
        'order_stuck' => [Ios::ClockCircle, AndroidOutlined::Schedule],
        'stock_out_revenue' => [Ios::Shippingbox, AndroidOutlined::Inventory2],
        'restock_due' => [Ios::Shippingbox, AndroidOutlined::Inventory2],
        'back_in_stock_waiting' => [Ios::Person2, AndroidOutlined::Group],
        'supplier_order_stale' => [Ios::DocText, AndroidOutlined::Assignment],
        'negative_margin' => [Ios::EurosignCircle, AndroidOutlined::EuroSymbol],
        'abandoned_carts_high_value' => [Ios::Cart, AndroidOutlined::ShoppingCart],
        'return_rate_spike' => [Ios::ArrowUturnLeft, AndroidOutlined::KeyboardReturn],
        'sales_drop' => [Ios::ArrowDownRight, AndroidOutlined::TrendingDown],
        'seo_position_drop' => [Ios::Magnifyingglass, AndroidOutlined::Search],
        'churn_spike' => [Ios::Person2, AndroidOutlined::Group],
        'goal_behind' => [Ios::Trophy, AndroidOutlined::EmojiEvents],
        'goal_reached' => [Ios::Trophy, AndroidOutlined::EmojiEvents],
        'pattern_detected' => [Ios::Bolt, AndroidOutlined::Bolt],
        'seasonal_peak_ahead' => [Ios::ArrowUpRight, AndroidOutlined::TrendingUp],
        'record_day' => [Ios::ArrowUpRight, AndroidOutlined::TrendingUp],
        'product_takeoff' => [Ios::ArrowUpRight, AndroidOutlined::TrendingUp],
        'vip_churn_risk' => [Ios::Person2, AndroidOutlined::Group],
    ];
    // Bento colour rhythm of a tile row: ink with a lime figure, lime, coral, then cream.
    $tileTones = [
        ['bg' => 'bg-theme-hero', 'figure' => 'text-theme-hero-figure', 'label' => 'text-white/80'],
        ['bg' => 'bg-[#D4F25C]', 'figure' => 'text-[#17170F]', 'label' => 'text-[#17170F]/70'],
        ['bg' => 'bg-[#FF6B4A]', 'figure' => 'text-[#17170F]', 'label' => 'text-[#17170F]/70'],
        ['bg' => 'bg-theme-surface', 'figure' => 'text-theme-on-surface', 'label' => 'text-theme-on-surface-variant'],
    ];
    $totalImpact = $this->totalImpact();
@endphp
{{-- Pushed from the header bell into a fresh native_root_stack, hence the
explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="Alertes" subtitle="{{ $stats['total'] }} ouvertes" display-mode="large" back />

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-10 gap-3">
        <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">Ce qui demande votre attention, du plus urgent au simple signal.</text>

        @if ($lastApiError)
            <row ref="alerts-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-2">
            @foreach ($this->statTiles() as $tile)
                @php $tone = $tileTones[$loop->index]; @endphp
                <pressable ref="alerts-stat-{{ $tile['key'] }}" class="flex-1 px-3 py-[10] rounded-[18] {{ $tone['bg'] }} {{ $tile['active'] ? 'border-theme-on-background border-[2]' : '' }}" @press="pickTile('{{ $tile['key'] }}')" a11y-label="{{ $tile['label'] }} : {{ $tile['count'] }}{{ $tile['active'] ? ', sélectionné' : '' }}">
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[24] tracking-tight {{ $tone['figure'] }}">{{ $tile['count'] }}</text>
                    <text font="semibold" class="mt-[2] text-[12] {{ $tone['label'] }}" :max-lines="1">{{ $tile['label'] }}</text>
                </pressable>
            @endforeach
        </row>

        @if ($totalImpact !== null)
            <row ref="alerts-total-impact" class="w-full items-center gap-[10] rounded-[16] bg-theme-info-soft px-4 py-3">
                <native:icon :ios="Ios::EurosignCircleFill" :android="AndroidOutlined::EuroSymbol" :size="17" class="text-theme-info-fg" />
                <text font="semibold" class="flex-1 text-[15] text-theme-info-fg">{{ Money::format($totalImpact, 0) }} d’impact estimé</text>
            </row>
        @endif

        @forelse ($this->visibleLevels() as $level => $groups)
            @php $tone = Alerts::LEVELS[$level]; @endphp
            <column ref="alerts-level-section-{{ $level }}" class="w-full gap-3">
                <row class="w-full items-center gap-2 px-1 pt-3">
                    <column class="h-[10] w-[10] rounded-full bg-theme-{{ $tone['dot'] }}" />
                    <text font="display" class="flex-1 text-[22] leading-[28px] tracking-tight text-theme-on-background">{{ $tone['label'] }}</text>
                </row>

                @foreach ($groups as $group)
                    @php
                        [$ios, $android] = $typeIcons[$group['type']] ?? [Ios::BellCircle, AndroidOutlined::Notifications];
                        $groupRef = 'alert-group-'.$group['type'].'-'.($group['shop']['public_id'] ?? 'account');
                        $hidden = max(0, ($group['count'] ?? 0) - count($group['items'] ?? []));
                    @endphp
                    <column ref="{{ $groupRef }}" class="w-full rounded-[22] bg-theme-surface {{ $group['muted'] ? 'opacity-60' : '' }}">
                        <row class="w-full items-center gap-3 px-4 py-3">
                            <column class="h-[34] w-[34] items-center justify-center rounded-[10] bg-theme-{{ $tone['soft'] }}">
                                <native:icon :ios="$ios" :android="$android" :size="17" class="text-theme-{{ $tone['fg'] }}" />
                            </column>
                            <column class="flex-1">
                                <text font="semibold" class="text-[16] text-theme-on-surface">{{ $group['label'] }} · {{ $group['count'] }}</text>
                                @if ($group['muted'])
                                    <text ref="{{ $groupRef }}-muted" class="text-[13] text-theme-on-surface-variant">Notifications coupées</text>
                                @elseif (filled($group['impact_formatted'] ?? null))
                                    <text class="text-[13] text-theme-on-surface-variant">{{ $group['impact_formatted'] }} d’impact</text>
                                @endif
                            </column>
                        </row>

                        @unless ($group['muted'])
                            <column class="w-full">
                                @foreach ($group['items'] as $item)
                                    @php $screen = $this->screenFor($item); @endphp
                                    <column class="h-[1] ml-[62] bg-theme-outline" />
                                    <column class="w-full gap-2 py-[10] pl-[62] pr-4">
                                        <pressable ref="alert-{{ $item['id'] }}-open" class="w-full" @press="openItem({{ $item['id'] }})" a11y-label="{{ $item['title'] }}">
                                            <row class="w-full items-center gap-2">
                                                <column class="flex-1">
                                                    <text ref="alert-{{ $item['id'] }}-label" class="text-[15] text-theme-on-surface">{{ $item['label'] }}{{ filled($item['impact_formatted'] ?? null) ? ' · '.$item['impact_formatted'] : '' }}</text>
                                                    @if ($item['title'] !== $item['label'])
                                                        <text class="text-[13] text-theme-on-surface-variant">{{ $item['title'] }}</text>
                                                    @endif
                                                </column>
                                                @if ($screen !== null)
                                                    <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                                                @endif
                                            </row>
                                        </pressable>
                                        @if ($item['dismissible'])
                                            <row class="w-full gap-2">
                                                <pressable ref="alert-{{ $item['id'] }}-snooze" class="h-[30] px-3 items-center justify-center rounded-full bg-theme-surface-variant" @press="snooze({{ $item['id'] }})" a11y-label="Reporter 7 jours : {{ $item['label'] }}">
                                                    @if ($actingOnAlert && $actingAlertId === $item['id'])
                                                        <activity-indicator size="small" />
                                                    @else
                                                        <row class="items-center gap-[5]">
                                                            <native:icon :ios="Ios::Moon" :android="AndroidOutlined::Snooze" :size="12" class="text-theme-on-surface" />
                                                            <text font="semibold" class="text-[13] text-theme-on-surface">Reporter 7 j</text>
                                                        </row>
                                                    @endif
                                                </pressable>
                                                <pressable ref="alert-{{ $item['id'] }}-dismiss" class="h-[30] px-3 items-center justify-center rounded-full bg-theme-surface-variant" @press="dismiss({{ $item['id'] }})" a11y-label="Ignorer : {{ $item['label'] }}">
                                                    <text font="semibold" class="text-[13] text-theme-danger-fg">Ignorer</text>
                                                </pressable>
                                            </row>
                                        @endif
                                    </column>
                                @endforeach
                                @if ($hidden > 0)
                                    <column class="h-[1] ml-[62] bg-theme-outline" />
                                    <text ref="{{ $groupRef }}-more" class="py-[10] pl-[62] pr-4 text-[13] text-theme-on-surface-variant">+ {{ $hidden }} autres</text>
                                @endif
                            </column>
                        @endunless
                    </column>
                @endforeach
            </column>
        @empty
            @if (! $lastApiError)
                <column ref="alerts-empty" class="w-full items-center px-5 py-12">
                    <column class="h-[64] w-[64] items-center justify-center rounded-full bg-[#D4F25C]">
                        <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="28" class="text-[#17170F]" />
                    </column>
                    <text font="display" class="mt-4 text-center text-[20] tracking-tight text-theme-on-surface">{{ $levelFilter === null ? 'Rien à traiter, tout tourne' : 'Aucune alerte à ce niveau' }}</text>
                </column>
            @endif
        @endforelse
    </column>
</refreshable>
