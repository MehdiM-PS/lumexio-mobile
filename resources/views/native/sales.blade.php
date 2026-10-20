@use('App\Support\Money')
@use('App\NativeComponents\Screens\Sales')
@php
    $card = 'w-full rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm';
    $kpis = $this->kpis();
@endphp
<refreshable @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="bold" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Ventes</text>

        @include('native.partials.sales-sections', ['active' => 'revenue'])

        @if ($lastApiError)
            <row ref="sales-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="{{ $card }} p-3">
            @include('native.partials.segmented', [
                'ref' => 'sales-period',
                'options' => array_values(Sales::PERIODS),
                'selected' => $this->periodIndex(),
                'method' => 'setSalesPeriod',
                'height' => 34,
            ])
            <row class="w-full mt-[10] px-1 items-center justify-between">
                <text ref="sales-date-range" font="semibold" class="text-xs text-theme-on-surface-variant">{{ $this->salesDateRangeLabel() }}</text>
                <pressable ref="sales-compare-toggle" class="py-[6]" @press="toggleCompare" a11y-label="Comparer" a11y-hint="{{ $compareEnabled ? 'Activé' : 'Désactivé' }}">
                    <row class="items-center gap-[10]">
                        <text font="semibold" class="text-sm text-theme-on-surface">Comparer</text>
                        @include('native.partials.switch', ['on' => $compareEnabled])
                    </row>
                </pressable>
            </row>
        </column>

        @foreach (array_chunk($kpis, 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    @php $up = $kpi['change'] >= 0; @endphp
                    <column class="flex-1 rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                        <text font="medium" class="text-xs uppercase tracking-wide text-theme-on-surface-variant">{{ $kpi['label'] }}</text>
                        <text font="bold" class="mt-[6] text-[21] tracking-tight text-theme-on-surface" content-transition="numeric" animate-duration="450" animate-easing="ease-out">{{ $kpi['current'] }}</text>
                        <row class="mt-[6]">
                            <column class="rounded-md px-[6] py-[2] {{ $up ? 'bg-theme-success-soft' : 'bg-theme-danger-soft' }}">
                                <text font="semibold" class="text-xs {{ $up ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $this->formatChange($kpi['change']) }}</text>
                            </column>
                        </row>
                        <text class="mt-1 text-[11] text-theme-on-surface-variant">vs {{ $this->previousPeriodName() }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if ($compareEnabled)
            <column ref="sales-comparison" class="{{ $card }}">
                <text font="semibold" class="px-4 pt-[14] pb-[10] text-[15] text-theme-on-surface">Comparaison : {{ $this->periodName() }} vs {{ $this->previousPeriodName() }}</text>
                <row class="w-full gap-2 px-4 py-[9] bg-theme-surface-variant">
                    <text font="semibold" class="w-[92] text-[11] uppercase tracking-wider text-theme-on-surface-variant">Métrique</text>
                    <text font="semibold" class="flex-1 text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Actuel</text>
                    <text font="semibold" class="flex-1 text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Précédent</text>
                    <text font="semibold" class="w-[60] text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Évol.</text>
                </row>
                @foreach ($kpis as $kpi)
                    <column class="w-full h-[1] bg-theme-outline" />
                    <row class="w-full gap-2 px-4 py-[11]">
                        <text font="semibold" class="w-[92] text-[13] text-theme-on-surface">{{ $kpi['short'] }}</text>
                        <text font="bold" class="flex-1 text-right text-[13] text-theme-on-surface">{{ $kpi['current'] }}</text>
                        <text class="flex-1 text-right text-[13] text-theme-on-surface-variant">{{ $kpi['previous'] }}</text>
                        <text font="bold" class="w-[60] text-right text-[13] {{ $kpi['change'] >= 0 ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $this->formatChange($kpi['change']) }}</text>
                    </row>
                @endforeach
            </column>
        @endif

        <column ref="sales-revenue-margin" class="{{ $card }} p-4">
            <text font="semibold" class="text-base text-theme-on-surface">CA et marge nette</text>
            <row class="mt-[6] gap-[14]">
                <row class="items-center gap-[6]">
                    <column class="h-[3] w-[14] rounded-[2] bg-theme-chart" />
                    <text class="text-xs text-theme-ink-muted">CA</text>
                </row>
                <row class="items-center gap-[6]">
                    <column class="h-[3] w-[14] rounded-[2] bg-[#3B82F6]" />
                    <text class="text-xs text-theme-ink-muted">Marge nette</text>
                </row>
            </row>
            <native:lumexio-chart
                ref="sales-revenue-chart"
                type="line"
                :labels="$revenueChart['labels'] ?? []"
                :series="$this->revenueSeries()"
                :unit="' '.Money::symbol()"
                :axis="false"
                :zoom="false"
                :legend="false"
                a11y-label="Courbes du chiffre d'affaires et de la marge nette par jour sur la période"
                class="w-full h-[150] mt-3"
            />
            <row class="w-full mt-[6] justify-between">
                @foreach ($this->revenueTicks() as $tick)
                    <text class="text-[11] text-theme-on-surface-variant">{{ $tick }}</text>
                @endforeach
            </row>
        </column>

        <column ref="sales-basket" class="{{ $card }} p-4">
            <row class="w-full items-center justify-between gap-2">
                <text font="semibold" class="text-base text-theme-on-surface">Évolution du panier moyen</text>
                <column class="rounded-md bg-theme-surface-variant px-2 py-[2]">
                    <text font="semibold" class="text-xs text-theme-ink-muted">{{ $this->basketViewLabel() }}</text>
                </column>
            </row>
            <row class="w-full h-[90] mt-[14] items-end gap-[3]" a11y-label="Évolution du panier moyen sur la période">
                @foreach ($this->basketBars() as $bar)
                    <column class="flex-1 h-[{{ $bar['height'] }}] rounded-[3] {{ $bar['latest'] ? 'bg-theme-chart' : 'bg-theme-primary-soft' }}" />
                @endforeach
            </row>
            <row class="mt-2 items-end gap-1">
                <text class="text-xs text-theme-on-surface-variant">Moyenne actuelle :</text>
                <text font="bold" class="text-xs text-theme-on-surface">{{ $kpis[2]['current'] }}</text>
            </row>
        </column>

        @if ($this->categoryWeeks() !== [])
            <column ref="sales-categories" class="{{ $card }} p-4">
                <text font="semibold" class="text-base text-theme-on-surface">CA par catégorie</text>
                <row class="w-full h-[120] mt-[14] items-end gap-[10]" a11y-label="Barres empilées du chiffre d'affaires par catégorie">
                    @foreach ($this->categoryWeeks() as $week)
                        <column class="flex-1 h-[{{ $week['height'] }}] gap-[2] justify-end">
                            @foreach ($week['parts'] as $part)
                                @if ($part['height'] > 0)
                                    <column class="w-full h-[{{ $part['height'] }}] rounded-[2] bg-[{{ $part['color'] }}]" />
                                @endif
                            @endforeach
                        </column>
                    @endforeach
                </row>
                <row class="w-full mt-[6] gap-[10]">
                    @foreach ($this->categoryWeeks() as $week)
                        <text class="flex-1 text-center text-[11] text-theme-on-surface-variant">{{ $week['label'] }}</text>
                    @endforeach
                </row>
                <column class="w-full h-[1] mt-[14] bg-theme-outline" />
                <column class="w-full pt-3 gap-2">
                    @foreach (array_chunk($this->categoryLegend(), 2) as $legendRow)
                        <row class="w-full gap-4">
                            @foreach ($legendRow as $category)
                                <row class="flex-1 items-center gap-2">
                                    <column class="h-[8] w-[8] rounded-full bg-[{{ $category['color'] }}]" />
                                    <text class="flex-1 text-[13] text-theme-ink-muted" :max-lines="1">{{ $category['name'] }}</text>
                                    <text font="semibold" class="text-[13] text-theme-on-surface">{{ $category['amount'] }}</text>
                                </row>
                            @endforeach
                            @if (count($legendRow) === 1)
                                <spacer />
                            @endif
                        </row>
                    @endforeach
                </column>
            </column>
        @endif

        <column ref="sales-top-products" class="{{ $card }} px-4 pt-4 pb-[6]">
            <text font="semibold" class="text-base text-theme-on-surface">Top produits par CA</text>
            @forelse ($this->topProductRows() as $product)
                <pressable class="w-full py-[11]" @navigate="$product['id'] ? '/stock/item/product/'.$product['id'] : '/stock'">
                    <row class="w-full justify-between gap-2">
                        <row class="flex-1 gap-2">
                            <text class="text-sm text-theme-on-surface-variant">{{ $loop->iteration }}</text>
                            <text font="semibold" class="flex-1 text-sm text-theme-on-surface" :max-lines="1">{{ $product['name'] }}</text>
                        </row>
                        <text font="bold" class="text-sm text-theme-on-surface">{{ $product['revenue'] }}</text>
                    </row>
                    <row class="w-full mt-[7] items-center gap-[10]">
                        <row class="flex-1 h-[5] rounded-full bg-theme-surface-variant">
                            @include('native.partials.bar-fill', ['percent' => $product['percent'], 'class' => 'h-full rounded-full bg-theme-chart'])
                        </row>
                        <text class="w-[72] text-right text-xs text-theme-on-surface-variant">{{ $product['sold'] }}</text>
                    </row>
                </pressable>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @empty
                <text class="py-3 text-sm text-theme-on-surface-variant">Aucune vente sur la période.</text>
            @endforelse
        </column>

        @if ($segments !== [])
            <column ref="sales-segments" class="{{ $card }} p-4">
                <row class="w-full items-end justify-between">
                    <text font="semibold" class="text-base text-theme-on-surface">Segmentation clients</text>
                    <pressable class="py-[6]" @navigate.replace="'/sales/customers'">
                        <text font="semibold" class="text-[13] text-theme-primary-fg">Clients</text>
                    </pressable>
                </row>
                <row class="w-full h-[12] mt-[14] gap-[2]">
                    @foreach ($this->segmentRows() as $segment)
                        @if ($segment['percent'] > 0)
                            @include('native.partials.bar-fill', ['percent' => $segment['percent'], 'class' => 'h-full rounded-full bg-['.($segment['color']).']'])
                        @endif
                    @endforeach
                </row>
                <column class="w-full mt-[14] gap-2">
                    @foreach (array_chunk($this->segmentRows(), 2) as $segmentRow)
                        <row class="w-full gap-2">
                            @foreach ($segmentRow as $segment)
                                <row class="flex-1 items-center gap-2 rounded-[10] bg-theme-surface-variant px-[10] py-2">
                                    <column class="h-[8] w-[8] rounded-full bg-[{{ $segment['color'] }}]" />
                                    <text class="flex-1 text-[13] text-theme-ink-muted">{{ $segment['label'] }}</text>
                                    <text font="bold" class="text-[13] text-theme-on-surface">{{ $segment['count'] }}</text>
                                </row>
                            @endforeach
                            @if (count($segmentRow) === 1)
                                <column class="flex-1" />
                            @endif
                        </row>
                    @endforeach
                </column>
            </column>
        @endif

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
