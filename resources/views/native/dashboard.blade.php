@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\Support\GoalPresenter')
@php
    // Grouped cards sit flat on the linen background, like an inset-grouped list:
    // cream, borderless, no shadow, iOS-sized corners.
    $card = 'w-full rounded-[22] bg-theme-surface';
    $separator = 'h-[1] bg-theme-outline';
    $dayWord = $this->dayWord();
    $forecastPercent = $widgets['ca_forecast_percent'] ?? null;
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Accueil', 'subtitle' => $this->subtitle()])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        <native:button-group ref="dashboard-day-scope" class="w-full" :options="['Hier', 'Aujourd’hui']" :value="$dayScope" @change="setDayScope" a11y-label="Journée affichée" />

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'dashboard-loading', 'class' => '-mt-[7] -mb-[8]'])

        @if ($syncStatus === 'failed')
            <row ref="dashboard-sync-failed" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkTriangleFill" :android="AndroidOutlined::Warning" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">
                    {{ filled($syncError) ? $syncError : 'La dernière synchronisation a échoué. Les données peuvent être obsolètes.' }}
                </text>
            </row>
        @elseif ($syncStatus === 'syncing')
            <row ref="dashboard-sync-syncing" class="w-full items-center gap-[10] rounded-[16] bg-theme-surface px-4 py-3">
                <activity-indicator size="small" />
                <text class="flex-1 text-[15] text-theme-on-surface">Synchronisation en cours…</text>
            </row>
        @endif

        @if ($lastApiError)
            <row ref="dashboard-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        {{-- Hero: the day's revenue on the ink card with its figure in lime, its hourly bars and
        the progress against the day's forecast. Hidden, like every revenue block, from members
        whose role can't read the revenue page. --}}
        @if ($metrics !== null)
        <column ref="dashboard-hero" class="w-full mt-1 rounded-[22] bg-theme-hero p-4">
            <row class="w-full items-center gap-[6]">
                <native:icon :ios="Ios::ChartLineUptrendXyaxis" :android="AndroidOutlined::ShowChart" :size="16" class="text-theme-hero-figure" />
                <text ref="dashboard-hero-day-label" font="semibold" class="text-[15] text-white">CA {{ $dayWord }}</text>
                <spacer />
                <text class="text-[15] text-white/75">{{ $this->heroDate() }}</text>
            </row>
            <text ref="dashboard-hero-revenue" font="display" class="mt-2 text-[44] leading-none tracking-tight text-theme-hero-figure" :max-lines="1" min-scale="0.6" content-transition="numeric" animate-duration="450" animate-easing="ease-out">
                {{ Money::format(abs($metrics['revenue_today'] ?? 0), 0) }}
            </text>
            <row ref="dashboard-hero-hours" class="w-full h-[56] mt-4 items-end gap-[3]" a11y-label="CA par heure">
                @foreach ($this->hourBars() as $bar)
                    <column class="flex-1 h-[{{ $bar['height'] }}] rounded-[2] {{ $bar['past'] ? 'bg-white/62' : 'bg-white/16' }}" />
                @endforeach
            </row>
            <row class="w-full mt-[6] justify-between">
                @foreach (['0 h', '6 h', '12 h', '18 h', '23 h'] as $tick)
                    <text class="text-[11] text-white/70">{{ $tick }}</text>
                @endforeach
            </row>
            @if ($forecastPercent !== null)
                <column class="w-full h-[1] mt-[14] mb-3 bg-white/14" />
                <row class="w-full items-end justify-between">
                    <text ref="dashboard-hero-delta" font="bold" class="text-[15] text-white">{{ number_format(abs($forecastPercent), 0, ',', ' ') }} % atteint</text>
                    <text ref="dashboard-hero-revenue-forecast" class="text-[15] text-white/75">sur {{ Money::format(abs($widgets['ca_forecast_predicted'] ?? 0), 0) }} prévus</text>
                </row>
                <row class="w-full h-[6] mt-2 rounded-full bg-white/16">
                    @include('native.partials.bar-fill', ['percent' => min(100, max(0, (int) round($forecastPercent))), 'class' => 'h-full rounded-full bg-theme-hero-figure'])
                </row>
            @endif
        </column>
        @endif

        {{-- Bento colour rhythm: next to the ink hero the tiles open on lime, then coral, then cream. --}}
        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            @php $rowIndex = $loop->index; @endphp
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    @php
                        $beat = $rowIndex === 0 ? $loop->index : null;
                        $tileBg = match ($beat) { 0 => 'bg-[#D4F25C]', 1 => 'bg-[#FF6B4A]', default => 'bg-theme-surface' };
                        $ink = $beat === null ? null : 'text-[#17170F]';
                    @endphp
                    <column ref="dashboard-kpi-{{ $rowIndex * 2 + $loop->index }}" class="flex-1 rounded-[20] {{ $tileBg }} p-[14]">
                        <row class="w-full items-center gap-[6]">
                            <native:icon :ios="$kpi['ios']" :android="$kpi['android']" :size="13" class="{{ $ink ?? 'text-theme-on-surface-variant' }}" />
                            <text font="semibold" class="flex-1 text-[13] {{ $ink ?? 'text-theme-on-surface-variant' }}" :max-lines="1">{{ $kpi['label'] }}</text>
                        </row>
                        <text font="display" class="mt-[6] text-[26] tracking-tight {{ $ink ?? 'text-theme-on-surface' }}" :max-lines="1" min-scale="0.6" content-transition="numeric" animate-duration="450" animate-easing="ease-out">{{ $kpi['value'] }}</text>
                        <text font="{{ $kpi['tone'] ? 'bold' : 'default' }}" class="mt-[2] text-[13] {{ $ink ?? ($kpi['tone'] ? 'text-theme-'.$kpi['tone'].'-fg' : 'text-theme-on-surface-variant') }}">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if ($goals !== [])
            @include('native.partials.section-header', ['title' => 'Objectifs', 'link' => '/sales/goals', 'linkLabel' => 'Tout voir'])
            <column ref="dashboard-goals" class="{{ $card }}">
                @foreach ($goals as $goal)
                    @php
                        $tone = GoalPresenter::status(GoalPresenter::statusKey($goal));
                        $bars = GoalPresenter::bars($goal);
                    @endphp
                    @unless ($loop->first)
                        <column class="{{ $separator }} ml-4" />
                    @endunless
                    <column class="w-full px-4 py-3">
                        <row class="w-full items-center justify-between gap-2">
                            <text font="medium" class="flex-1 text-[16] text-theme-on-surface" :max-lines="1">{{ $goal['name'] }} · {{ GoalPresenter::periodLabel($goal) }}</text>
                            <text font="bold" class="text-[14] text-theme-{{ $tone['fg'] }}">{{ $tone['label'] }}</text>
                        </row>
                        <column class="w-full mt-1">
                            @include('native.partials.goal-bar', ['bars' => $bars, 'tone' => $tone, 'trackHeight' => 8])
                        </column>
                        <text class="mt-[2] text-[14] text-theme-on-surface-variant">{{ GoalPresenter::formatValue($goal['metric'], $goal['current_period']['actual'] ?? null) }} sur {{ GoalPresenter::formatValue($goal['metric'], $goal['current_period']['target'] ?? $goal['target']) }} · {{ $bars['percent'] }} %</text>
                    </column>
                @endforeach
            </column>
        @endif

        @if (filled($insights['synthesis'] ?? null) || $this->insightGroups() !== [])
            @include('native.partials.section-header', ['title' => 'À retenir · '.$dayWord])
            <column ref="dashboard-insights" class="{{ $card }}">
                @if (filled($insights['synthesis'] ?? null))
                    <row class="w-full gap-[10] p-4 items-start">
                        <row class="h-[20] items-center gap-1 rounded-full bg-[#D4F25C] px-[7]">
                            <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="11" class="text-[#17170F]" />
                            <text font="bold" class="text-[11] text-[#17170F]">IA</text>
                        </row>
                        <text ref="dashboard-insights-synthesis" font="medium" class="flex-1 text-[15] leading-[21px] text-theme-on-surface">{{ $insights['synthesis'] }}</text>
                    </row>
                @endif
                @foreach ($this->insightGroups() as $group)
                    @if (! $loop->first || filled($insights['synthesis'] ?? null))
                        <column class="{{ $separator }}" />
                    @endif
                    <text font="semibold" class="px-4 pt-3 text-[13] text-theme-on-surface-variant">{{ $group['title'] }}</text>
                    @foreach ($group['items'] as $item)
                        @unless ($loop->first)
                            <column class="{{ $separator }} ml-[60]" />
                        @endunless
                        <pressable class="w-full" @press="openInsight('{{ $item['id'] }}')" a11y-label="{{ $item['kind'] }} : {{ $item['text'] }}">
                            <row class="w-full gap-3 px-4 py-3 items-center">
                                <column class="h-[32] w-[32] items-center justify-center rounded-[9] bg-theme-{{ $item['soft'] }}">
                                    <native:icon :ios="$item['ios']" :android="$item['android']" :size="16" class="text-theme-{{ $item['fg'] }}" />
                                </column>
                                <column class="flex-1 gap-[1]">
                                    <text font="semibold" class="text-[12] text-theme-{{ $item['fg'] }}">{{ $item['kind'] }}</text>
                                    <text class="text-[15] leading-[20px] text-theme-on-surface">{{ $item['text'] }}</text>
                                </column>
                                <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                            </row>
                        </pressable>
                    @endforeach
                @endforeach
            </column>
        @endif

        @if ($revenue30d !== null)
            @include('native.partials.section-header', ['title' => 'CA sur 30 jours', 'note' => 'moy. '.Money::format($this->revenue30dTotal() / max(1, count($revenue30d['revenue'] ?? [])), 0).'/j'])
            <column ref="dashboard-revenue-30d" class="{{ $card }} p-4">
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[28] tracking-tight text-theme-on-surface">{{ Money::format($this->revenue30dTotal(), 0) }}</text>
                <native:lumexio-chart
                    ref="dashboard-revenue-30d-chart"
                    type="area"
                    :labels="$revenue30d['labels'] ?? []"
                    :series="[['name' => 'CA', 'data' => $revenue30d['revenue'] ?? [], 'fill' => true, 'color' => 'theme:chart']]"
                    :unit="' '.Money::symbol()"
                    :axis="false"
                    :zoom="false"
                    :legend="false"
                    a11y-label="CA quotidien sur 30 jours"
                    class="w-full h-[140] mt-3"
                />
            </column>
        @endif

        @if ($topProducts !== null)
            @include('native.partials.section-header', ['title' => 'Top 5 produits · '.$dayWord, 'link' => '/sales', 'linkLabel' => 'Catalogue'])
            <column ref="dashboard-top-products" class="{{ $card }}">
                @forelse ($topProducts as $product)
                    @unless ($loop->first)
                        <column class="{{ $separator }} ml-[68]" />
                    @endunless
                    <pressable class="w-full" @navigate="filled($product['product_id'] ?? null) ? '/stock/item/product/'.$product['product_id'] : '/stock'" a11y-label="{{ $product['name'] ?? '' }}">
                        <row class="w-full items-center gap-3 px-4 py-[10]">
                            <column class="h-[40] w-[40] items-center justify-center rounded-[10] bg-theme-{{ $this->thumbTone($loop->index) }}">
                                <text font="bold" class="text-[13] text-theme-ink-muted">{{ $this->initials($product['name'] ?? '') }}</text>
                            </column>
                            <column class="flex-1 gap-0">
                                <text font="medium" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $product['name'] ?? '' }}</text>
                                <text class="text-[13] text-theme-on-surface-variant" :max-lines="1">{{ collect([$product['category'] ?? null, ($product['quantity'] ?? 0).' '.(($product['quantity'] ?? 0) > 1 ? 'vendus' : 'vendu')])->filter()->implode(' · ') }}</text>
                            </column>
                            <text font="display" class="text-[17] tracking-tight text-theme-on-surface">{{ Money::format($product['revenue'] ?? 0, 0) }}</text>
                            <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                        </row>
                    </pressable>
                @empty
                    <text ref="dashboard-top-products-empty" class="p-4 text-[15] text-theme-on-surface-variant">Aucune vente {{ $dayWord }}.</text>
                @endforelse
            </column>
        @endif

        <row class="w-full mt-3 gap-3">
            @if ($stockStats !== null || $threatenedRevenue !== null)
            <pressable ref="dashboard-stockouts" class="flex-1 rounded-[20] bg-theme-surface p-[14]" @navigate="'/stock/restock'" a11y-label="Ruptures sur 7 jours">
                <row class="w-full items-center gap-[6]">
                    <native:icon :ios="Ios::ExclamationmarkTriangle" :android="AndroidOutlined::Warning" :size="13" class="text-theme-warning" />
                    <text font="semibold" class="flex-1 text-[13] text-theme-on-surface-variant">Ruptures 7 j</text>
                </row>
                <row class="mt-[6] items-end gap-2">
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" ref="dashboard-kpi-critical-stock" font="display" class="text-[26] tracking-tight text-theme-on-surface">{{ $this->criticalStockCount() }}</text>
                    <text font="bold" class="pb-1 text-[13] {{ $this->criticalStockCount() > 0 ? 'text-theme-warning-fg' : 'text-theme-success-fg' }}">{{ $this->criticalStockCount() > 0 ? 'À surveiller' : 'Rien à signaler' }}</text>
                </row>
                <text ref="dashboard-revenue-at-risk" class="mt-[2] text-[13] leading-[17px] text-theme-ink-muted">{{ $threatenedRevenue > 0 ? Money::format($threatenedRevenue, 0).' de CA menacé · réapprovisionner' : 'Aucun CA menacé' }}</text>
            </pressable>
            @endif
            <column ref="dashboard-next-event" class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                <row class="w-full items-center gap-[6]">
                    <native:icon :ios="Ios::Calendar" :android="AndroidOutlined::CalendarMonth" :size="13" class="text-theme-on-surface-variant" />
                    <text font="semibold" class="flex-1 text-[13] text-theme-on-surface-variant">Prochain événement</text>
                </row>
                @if ($event = $this->nextEvent())
                    <row class="mt-2 items-center gap-[10]">
                        <column class="w-[40] rounded-[10] bg-theme-surface-variant">
                            <column class="w-full items-center rounded-[10] bg-[#FF6B4A] py-[2]">
                                <text font="bold" class="text-[9] tracking-wider text-[#17170F]">{{ $event['month'] }}</text>
                            </column>
                            <column class="w-full items-center pt-[2] pb-[3]">
                                <text font="display" class="text-[17] text-theme-on-surface">{{ $event['day'] }}</text>
                            </column>
                        </column>
                        <column class="flex-1 gap-0">
                            <text font="semibold" class="text-[15] text-theme-on-surface" :max-lines="2">{{ $event['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant">{{ $event['in'] }}</text>
                        </column>
                    </row>
                @else
                    <text class="mt-2 text-[13] text-theme-on-surface-variant">Aucun événement prévu</text>
                @endif
            </column>
        </row>

        {{--
            accountInitials/accountName/accountEmail are passed explicitly:
            NativeComponent::renderBladeBoundToSelf() only binds `$this` for
            the top-level view, so `$this->...()` fails inside an @include'd
            partial. Public properties ($accountPlan, $shopSheetOpen, …) are
            already in scope.
        --}}
        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
