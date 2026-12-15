@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\Sales')
@php
    // Grouped cards flat on the linen background, like an inset-grouped list.
    $card = 'w-full rounded-[22] bg-theme-surface';
    $separator = 'h-[1] bg-theme-outline';
    $kpis = $this->kpis();
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Ventes'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.sales-sections', ['active' => 'revenue'])

        @if ($lastApiError)
            <row ref="sales-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <native:button-group ref="sales-period" class="w-full mt-1" :options="array_values(Sales::PERIODS)" :value="$this->periodIndex()" @change="setSalesPeriod" a11y-label="Période" />

        {{-- A Settings-style row: the label and the period's dates on the leading edge, the
        system switch trailing. --}}
        <row class="{{ $card }} items-center gap-3 px-4 py-[10]">
            <column class="flex-1 gap-[1]">
                <text class="text-[16] text-theme-on-surface">Comparer</text>
                <text ref="sales-date-range" class="text-[13] text-theme-on-surface-variant">{{ $this->salesDateRangeLabel() }}</text>
            </column>
            <native:toggle ref="sales-compare-toggle" :value="$compareEnabled" @change="toggleCompare" a11y-label="Comparer à la période précédente" />
        </row>

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'sales-loading', 'class' => '-mt-[7] -mb-[8]'])

        @foreach (array_chunk($kpis, 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    @php $up = $kpi['change'] >= 0; @endphp
                    <column class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                        <text font="semibold" class="text-[13] text-theme-on-surface-variant" :max-lines="1">{{ $kpi['label'] }}</text>
                        <text font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6" content-transition="numeric" animate-duration="450" animate-easing="ease-out">{{ $kpi['current'] }}</text>
                        <row class="mt-[6] items-center gap-[6]">
                            <column class="rounded-full px-2 py-[2] {{ $up ? 'bg-[#D4F25C]' : 'bg-theme-danger-soft' }}">
                                <text font="bold" class="text-[12] {{ $up ? 'text-[#17170F]' : 'text-theme-danger-fg' }}">{{ $this->formatChange($kpi['change']) }}</text>
                            </column>
                            <text class="flex-1 text-[12] text-theme-on-surface-variant" :max-lines="1">vs {{ $this->previousPeriodName() }}</text>
                        </row>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if ($compareEnabled)
            @include('native.partials.section-header', ['title' => 'Comparaison'])
            <column ref="sales-comparison" class="{{ $card }}">
                <text class="px-4 pt-3 pb-2 text-[13] text-theme-on-surface-variant">Comparaison : {{ $this->periodName() }} vs {{ $this->previousPeriodName() }}</text>
                @foreach ($kpis as $kpi)
                    <column class="{{ $separator }} ml-4" />
                    <row class="w-full items-center gap-2 px-4 py-[11]">
                        <text class="flex-1 text-[15] text-theme-on-surface">{{ $kpi['short'] }}</text>
                        <column class="items-end gap-0">
                            <text font="semibold" class="text-[15] text-theme-on-surface">{{ $kpi['current'] }}</text>
                            <text class="text-[12] text-theme-on-surface-variant">{{ $kpi['previous'] }}</text>
                        </column>
                        <text font="bold" class="w-[64] text-right text-[14] {{ $kpi['change'] >= 0 ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $this->formatChange($kpi['change']) }}</text>
                    </row>
                @endforeach
            </column>
        @endif

        @include('native.partials.section-header', ['title' => 'CA et marge nette'])
        <column ref="sales-revenue-margin" class="{{ $card }} p-4">
            <row class="gap-[14]">
                <row class="items-center gap-[6]">
                    <column class="h-[3] w-[14] rounded-[2] bg-theme-chart" />
                    <text class="text-[13] text-theme-ink-muted">CA</text>
                </row>
                <row class="items-center gap-[6]">
                    <column class="h-[3] w-[14] rounded-[2] bg-[#1C86B8]" />
                    <text class="text-[13] text-theme-ink-muted">Marge nette</text>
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
        </column>

        @include('native.partials.section-header', ['title' => 'Panier moyen', 'note' => $this->basketViewLabel()])
        <column ref="sales-basket" class="{{ $card }} p-4">
            <row class="items-end gap-[6]">
                <text font="display" class="text-[24] tracking-tight text-theme-on-surface">{{ $kpis[2]['current'] }}</text>
                <text class="pb-[3] text-[13] text-theme-on-surface-variant">en moyenne</text>
            </row>
            <row class="w-full h-[90] mt-3 items-end gap-[3]" a11y-label="Évolution du panier moyen sur la période">
                @foreach ($this->basketBars() as $bar)
                    <column class="flex-1 h-[{{ $bar['height'] }}] rounded-[3] {{ $bar['latest'] ? 'bg-theme-chart' : 'bg-theme-primary-soft' }}" />
                @endforeach
            </row>
        </column>

        @if ($this->categoryWeeks() !== [])
            @include('native.partials.section-header', ['title' => 'CA par catégorie'])
            <column ref="sales-categories" class="{{ $card }}">
                <column class="w-full p-4">
                    <row class="w-full h-[120] items-end gap-[10]" a11y-label="Barres empilées du chiffre d'affaires par catégorie">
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
                </column>
                @foreach ($this->categoryLegend() as $category)
                    <column class="{{ $separator }} ml-4" />
                    <row class="w-full items-center gap-3 px-4 py-[11]">
                        <column class="h-[10] w-[10] rounded-full bg-[{{ $category['color'] }}]" />
                        <text class="flex-1 text-[15] text-theme-on-surface" :max-lines="1">{{ $category['name'] }}</text>
                        <text font="semibold" class="text-[15] text-theme-on-surface">{{ $category['amount'] }}</text>
                    </row>
                @endforeach
            </column>
        @endif

        @include('native.partials.section-header', ['title' => 'Top produits par CA'])
        <column ref="sales-top-products" class="{{ $card }}">
            @forelse ($this->topProductRows() as $product)
                @unless ($loop->first)
                    <column class="{{ $separator }} ml-4" />
                @endunless
                <pressable class="w-full" @navigate="$product['id'] ? '/stock/item/product/'.$product['id'] : '/stock'" a11y-label="{{ $product['name'] }}, {{ $product['revenue'] }}">
                    <row class="w-full items-center gap-3 px-4 py-[11]">
                        <column class="flex-1 gap-[6]">
                            <row class="w-full items-center gap-2">
                                <text font="medium" class="flex-1 text-[16] text-theme-on-surface" :max-lines="1">{{ $product['name'] }}</text>
                                <text font="display" class="text-[16] tracking-tight text-theme-on-surface">{{ $product['revenue'] }}</text>
                            </row>
                            <row class="w-full items-center gap-[10]">
                                <row class="flex-1 h-[5] rounded-full bg-theme-surface-variant">
                                    @include('native.partials.bar-fill', ['percent' => $product['percent'], 'class' => 'h-full rounded-full bg-theme-chart'])
                                </row>
                                <text class="text-[13] text-theme-on-surface-variant">{{ $product['sold'] }}</text>
                            </row>
                        </column>
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                    </row>
                </pressable>
            @empty
                <text class="p-4 text-[15] text-theme-on-surface-variant">Aucune vente sur la période.</text>
            @endforelse
        </column>

        @if ($segments !== [])
            @include('native.partials.section-header', ['title' => 'Segmentation clients'])
            <column ref="sales-segments" class="{{ $card }}">
                <column class="w-full px-4 pt-4 pb-3">
                    <row class="w-full h-[12] gap-[2]">
                        @foreach ($this->segmentRows() as $segment)
                            @if ($segment['percent'] > 0)
                                @include('native.partials.bar-fill', ['percent' => $segment['percent'], 'class' => 'h-full rounded-full bg-['.($segment['color']).']'])
                            @endif
                        @endforeach
                    </row>
                </column>
                @foreach ($this->segmentRows() as $segment)
                    <column class="{{ $separator }} ml-4" />
                    <row class="w-full items-center gap-3 px-4 py-[11]">
                        <column class="h-[10] w-[10] rounded-full bg-[{{ $segment['color'] }}]" />
                        <text class="flex-1 text-[15] text-theme-on-surface">{{ $segment['label'] }}</text>
                        <text font="semibold" class="text-[15] text-theme-on-surface">{{ $segment['count'] }}</text>
                    </row>
                @endforeach
                <column class="{{ $separator }}" />
                <pressable ref="sales-segments-customers" class="w-full" @navigate.replace.fade="'/sales/customers'" a11y-label="Voir les clients">
                    <row class="w-full items-center px-4 py-[11]">
                        <text font="semibold" class="flex-1 text-[15] text-theme-primary-fg">Voir les clients</text>
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                    </row>
                </pressable>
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
