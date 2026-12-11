@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\Support\GoalPresenter')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $overline = 'text-xs uppercase tracking-wide text-theme-on-surface-variant';
    $dayWord = $this->dayWord();
    $forecastPercent = $widgets['ca_forecast_percent'] ?? null;
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <row class="w-full items-end justify-between gap-3">
            <column class="flex-1 gap-1">
                <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Vue d'ensemble</text>
                <row class="items-center gap-[6]">
                    <column class="h-[6] w-[6] rounded-full bg-theme-success" />
                    <text ref="dashboard-subtitle" class="text-xs text-theme-on-surface-variant">{{ $this->subtitle() }}</text>
                </row>
            </column>
        </row>

        @include('native.partials.segmented', [
            'ref' => 'dashboard-day-scope',
            'options' => ['Hier', 'Aujourd’hui'],
            'selected' => $dayScope,
            'method' => 'setDayScope',
        ])

        @if ($syncStatus === 'failed')
            <row ref="dashboard-sync-failed" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <native:icon :ios="Ios::ExclamationmarkTriangle" :android="AndroidOutlined::Warning" :size="16" class="text-theme-danger-fg" />
                <text class="flex-1 text-[13] text-theme-danger-fg">
                    {{ filled($syncError) ? $syncError : 'La dernière synchronisation a échoué. Les données peuvent être obsolètes.' }}
                </text>
            </row>
        @elseif ($syncStatus === 'syncing')
            <row ref="dashboard-sync-syncing" class="w-full items-center gap-2 rounded-xl bg-theme-primary-soft px-4 py-[10]">
                <activity-indicator size="small" />
                <text class="flex-1 text-[13] text-theme-primary-fg">Synchronisation en cours…</text>
            </row>
        @endif

        @if ($lastApiError)
            <row ref="dashboard-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        {{-- Hero: the day's CA on the ink hero with its figure in lime, its hourly bars and the
        progress against the day's forecast. Hidden, like every revenue block, from members
        whose role can't read the revenue page. --}}
        @if ($metrics !== null)
        <column ref="dashboard-hero" class="w-full rounded-[28] bg-theme-hero p-5 shadow-lg">
            <row class="w-full items-center gap-2">
                <column class="h-[22] w-[22] items-center justify-center rounded-[7] bg-white/14">
                    <native:icon :ios="Ios::ChartLineUptrendXyaxis" :android="AndroidOutlined::ShowChart" :size="13" class="text-white" />
                </column>
                <text ref="dashboard-hero-day-label" font="medium" class="text-xs uppercase tracking-wide text-white/80">CA {{ $dayWord }}</text>
                <spacer />
                <text class="text-xs text-white/80">{{ $this->heroDate() }}</text>
            </row>
            <text ref="dashboard-hero-revenue" font="display" class="mt-[10] text-[46] leading-none tracking-tight text-theme-hero-figure" content-transition="numeric" animate-duration="450" animate-easing="ease-out">
                {{ Money::format(abs($metrics['revenue_today'] ?? 0), 0) }}
            </text>
            <row ref="dashboard-hero-hours" class="w-full h-[56] mt-[18] items-end gap-[3]" a11y-label="CA par heure">
                @foreach ($this->hourBars() as $bar)
                    <column class="flex-1 h-[{{ $bar['height'] }}] rounded-[2] {{ $bar['past'] ? 'bg-white/62' : 'bg-white/16' }}" />
                @endforeach
            </row>
            <row class="w-full mt-[6] justify-between">
                @foreach (['00h', '06h', '12h', '18h', '23h'] as $tick)
                    <text class="text-[10] text-white/65">{{ $tick }}</text>
                @endforeach
            </row>
            @if ($forecastPercent !== null)
                <row class="w-full h-[6] mt-4 rounded-full bg-white/16">
                    @include('native.partials.bar-fill', ['percent' => min(100, max(0, (int) round($forecastPercent))), 'class' => 'h-full rounded-full bg-white'])
                </row>
                <row class="w-full mt-2 justify-between">
                    <text ref="dashboard-hero-delta" font="bold" class="text-[13] text-white">{{ number_format(abs($forecastPercent), 0, ',', ' ') }} % atteint</text>
                    <text ref="dashboard-hero-revenue-forecast" class="text-[13] text-white/80">sur {{ Money::format(abs($widgets['ca_forecast_predicted'] ?? 0), 0) }} prévu</text>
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
                        $tileBg = match ($beat) { 0 => 'bg-[#D4F25C]', 1 => 'bg-[#FF6B4A]', default => 'bg-theme-surface border border-theme-card-line' };
                        $ink = $beat === null ? null : 'text-[#17170F]';
                    @endphp
                    <column ref="dashboard-kpi-{{ $rowIndex * 2 + $loop->index }}" class="flex-1 rounded-3xl {{ $tileBg }} shadow-sm p-[14]">
                        <row class="w-full items-center justify-between">
                            <text font="medium" class="text-xs uppercase tracking-wide {{ $ink ?? 'text-theme-on-surface-variant' }}">{{ $kpi['label'] }}</text>
                            <column class="h-[26] w-[26] items-center justify-center rounded-lg {{ $beat === null ? 'bg-theme-surface-variant' : 'bg-[#17170F]/8' }}">
                                <native:icon :ios="$kpi['ios']" :android="$kpi['android']" :size="14" class="{{ $ink ?? 'text-theme-on-surface-variant' }}" />
                            </column>
                        </row>
                        <text font="display" class="mt-[6] text-[22] tracking-tight {{ $ink ?? 'text-theme-on-surface' }}" content-transition="numeric" animate-duration="450" animate-easing="ease-out">{{ $kpi['value'] }}</text>
                        <text font="{{ $kpi['tone'] ? 'semibold' : 'default' }}" class="mt-1 text-xs {{ $ink ?? ($kpi['tone'] ? 'text-theme-'.$kpi['tone'].'-fg' : 'text-theme-on-surface-variant') }}">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if ($goals !== [])
            <column ref="dashboard-goals" class="{{ $card }} p-4">
                <row class="w-full items-end justify-between">
                    <text font="semibold" class="text-base text-theme-on-surface">Objectifs</text>
                    <pressable ref="dashboard-goals-see-all" class="py-[6]" @navigate="'/sales/goals'">
                        <text font="semibold" class="text-[13] text-theme-primary-fg">Tous les objectifs</text>
                    </pressable>
                </row>
                @foreach ($goals as $goal)
                    @php
                        $tone = GoalPresenter::status(GoalPresenter::statusKey($goal));
                        $bars = GoalPresenter::bars($goal);
                    @endphp
                    @unless ($loop->first)
                        <column class="w-full h-[1] mt-[10] bg-theme-outline" />
                    @endunless
                    <column class="w-full pt-[14] pb-1">
                        <row class="w-full items-center justify-between gap-2">
                            <row class="flex-1 items-center gap-1">
                                <text font="semibold" class="text-sm text-theme-on-surface">{{ $goal['name'] }}</text>
                                <text class="text-sm text-theme-on-surface-variant">· {{ GoalPresenter::periodLabel($goal) }}</text>
                            </row>
                            <row class="items-center gap-[6] rounded-md bg-theme-{{ $tone['soft'] }} px-2 py-[2]">
                                <column class="h-[6] w-[6] rounded-full bg-theme-{{ $tone['dot'] }}" />
                                <text font="semibold" class="text-xs text-theme-{{ $tone['fg'] }}">{{ $tone['label'] }}</text>
                            </row>
                        </row>
                        <column class="w-full mt-2">
                            @include('native.partials.goal-bar', ['bars' => $bars, 'tone' => $tone])
                        </column>
                        <row class="mt-[6] items-end gap-1">
                            <text font="bold" class="text-[13] text-theme-on-surface">{{ GoalPresenter::formatValue($goal['metric'], $goal['current_period']['actual'] ?? null) }}</text>
                            <text class="text-[13] text-theme-ink-muted">sur {{ GoalPresenter::formatValue($goal['metric'], $goal['current_period']['target'] ?? $goal['target']) }} · {{ $bars['percent'] }} %</text>
                        </row>
                    </column>
                @endforeach
            </column>
        @endif

        @if (filled($insights['synthesis'] ?? null) || $this->insightGroups() !== [])
            <column ref="dashboard-insights" class="{{ $card }} p-4">
                <text font="serif" class="text-2xl leading-[30px] text-theme-on-surface">À retenir · {{ $dayWord }}</text>
                @if (filled($insights['synthesis'] ?? null))
                    <row class="w-full mt-3 gap-[10] rounded-xl bg-theme-primary-soft p-3 items-start">
                        <row class="h-[20] items-center gap-1 rounded-md bg-theme-primary px-[7]">
                            <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="11" class="text-theme-on-primary" />
                            <text font="bold" class="text-[11] text-theme-on-primary">IA</text>
                        </row>
                        <text ref="dashboard-insights-synthesis" font="medium" class="flex-1 text-[13] leading-[19px] text-theme-primary-fg">{{ $insights['synthesis'] }}</text>
                    </row>
                @endif
                @foreach ($this->insightGroups() as $group)
                    <column class="w-full mt-4">
                        <text font="semibold" class="mb-1 text-xs uppercase tracking-wider text-theme-on-surface-variant">{{ $group['title'] }}</text>
                        @foreach ($group['items'] as $item)
                            <row class="w-full gap-3 py-[10] items-start">
                                <column class="h-[32] w-[32] items-center justify-center rounded-[10] bg-theme-{{ $item['soft'] }}">
                                    <native:icon :ios="$item['ios']" :android="$item['android']" :size="16" class="text-theme-{{ $item['fg'] }}" />
                                </column>
                                <column class="flex-1 gap-[1]">
                                    <text font="semibold" class="text-[11] text-theme-{{ $item['fg'] }}">{{ $item['kind'] }}</text>
                                    <text class="text-sm leading-[19px] text-theme-on-surface">{{ $item['text'] }}</text>
                                </column>
                                <pressable class="self-center py-2 pl-1" @press="openInsight('{{ $item['id'] }}')" a11y-label="Voir">
                                    <text font="semibold" class="text-[13] text-theme-primary-fg">Voir</text>
                                </pressable>
                            </row>
                        @endforeach
                    </column>
                @endforeach
            </column>
        @endif

        @if ($revenue30d !== null)
        <column ref="dashboard-revenue-30d" class="{{ $card }} p-4">
            <row class="w-full items-end justify-between">
                <text font="semibold" class="text-base text-theme-on-surface">CA sur 30 jours</text>
                <text class="text-xs text-theme-on-surface-variant">moy. {{ Money::format($this->revenue30dTotal() / max(1, count($revenue30d['revenue'] ?? [])), 0) }}/j</text>
            </row>
            <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-2xl tracking-tight text-theme-on-surface">{{ Money::format($this->revenue30dTotal(), 0) }}</text>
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
        <column ref="dashboard-top-products" class="{{ $card }} px-4 pt-4 pb-[6]">
            <row class="w-full items-end justify-between">
                <text font="semibold" class="text-base text-theme-on-surface">Top 5 produits · {{ $dayWord }}</text>
                <pressable class="py-[6]" @navigate="'/sales'">
                    <text font="semibold" class="text-[13] text-theme-primary-fg">Catalogue</text>
                </pressable>
            </row>
            @forelse ($topProducts as $product)
                <pressable class="w-full py-[10]" @navigate="filled($product['product_id'] ?? null) ? '/stock/item/product/'.$product['product_id'] : '/stock'">
                    <row class="w-full items-center gap-3">
                        <text font="bold" class="w-[18] text-[13] text-theme-on-surface-variant">{{ $loop->iteration }}</text>
                        <column class="h-[40] w-[40] items-center justify-center rounded-[10] bg-theme-{{ $this->thumbTone($loop->index) }}">
                            <text font="bold" class="text-xs text-theme-ink-muted">{{ $this->initials($product['name'] ?? '') }}</text>
                        </column>
                        <column class="flex-1 gap-0">
                            <text font="semibold" class="text-sm text-theme-on-surface" :max-lines="1">{{ $product['name'] ?? '' }}</text>
                            <text class="text-xs text-theme-on-surface-variant">{{ $product['category'] ?? '' }}</text>
                        </column>
                        <column class="items-end gap-0">
                            <text font="bold" class="text-sm text-theme-on-surface">{{ Money::format($product['revenue'] ?? 0, 0) }}</text>
                            <text class="text-xs text-theme-on-surface-variant">{{ $product['quantity'] ?? 0 }} {{ ($product['quantity'] ?? 0) > 1 ? 'vendus' : 'vendu' }}</text>
                        </column>
                    </row>
                </pressable>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @empty
                <text ref="dashboard-top-products-empty" class="py-3 text-sm text-theme-on-surface-variant">Aucune vente {{ $dayWord }}.</text>
            @endforelse
        </column>
        @endif

        <row class="w-full gap-3">
            @if ($stockStats !== null || $threatenedRevenue !== null)
            <pressable ref="dashboard-stockouts" class="flex-1 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]" @navigate="'/stock/restock'">
                <row class="w-full items-center justify-between">
                    <text font="medium" class="{{ $overline }}">Ruptures 7 j</text>
                    <native:icon :ios="Ios::ExclamationmarkTriangle" :android="AndroidOutlined::Warning" :size="16" class="text-theme-warning" />
                </row>
                <row class="mt-[6] items-end gap-2">
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" ref="dashboard-kpi-critical-stock" font="display" class="text-[26] text-theme-on-surface">{{ $this->criticalStockCount() }}</text>
                    <text font="semibold" class="text-[13] {{ $this->criticalStockCount() > 0 ? 'text-theme-warning-fg' : 'text-theme-success-fg' }}">{{ $this->criticalStockCount() > 0 ? 'À surveiller' : 'Rien à signaler' }}</text>
                </row>
                <text ref="dashboard-revenue-at-risk" class="mt-1 text-xs leading-[16px] text-theme-ink-muted">{{ $threatenedRevenue > 0 ? Money::format($threatenedRevenue, 0).' de CA menacé · réapprovisionner' : 'Aucun CA menacé' }}</text>
            </pressable>
            @endif
            <column ref="dashboard-next-event" class="flex-1 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                <text font="medium" class="{{ $overline }}">Prochain événement</text>
                @if ($event = $this->nextEvent())
                    <row class="mt-2 items-center gap-[10]">
                        <column class="w-[40] rounded-[10] border border-theme-outline">
                            <column class="w-full items-center rounded-[9] bg-theme-primary py-[2]">
                                <text font="bold" class="text-[9] tracking-wider text-theme-on-primary">{{ $event['month'] }}</text>
                            </column>
                            <column class="w-full items-center pt-[2] pb-[3]">
                                <text font="bold" class="text-[17] text-theme-on-surface">{{ $event['day'] }}</text>
                            </column>
                        </column>
                        <column class="flex-1 gap-0">
                            <text font="semibold" class="text-[15] text-theme-on-surface" :max-lines="2">{{ $event['name'] }}</text>
                            <text class="text-xs text-theme-on-surface-variant">{{ $event['in'] }}</text>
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
