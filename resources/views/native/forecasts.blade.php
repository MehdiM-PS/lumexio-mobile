@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\Forecasts')
@php
    $card = 'w-full rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm';
    $overline = 'text-xs uppercase tracking-wide text-theme-on-surface-variant';
    $confidence = $this->confidence();
    $lowConfidence = $confidence > 0 && $confidence < 60;
    $trend = $this->trend();
    $revenueChart = $this->revenueChart();
    $productChart = $this->productChart();
    $heatmap = $this->heatmap();
    $fill = fn (string $color) => str_starts_with($color, 'theme:') ? 'bg-theme-'.substr($color, 6) : "bg-[{$color}]";
@endphp
<refreshable @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <column class="w-full">
            <text font="bold" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Prévisions</text>
            <text class="mt-1 text-[13] text-theme-ink-muted">Anticipez votre demande et optimisez vos stocks</text>
        </column>

        @if ($lastApiError)
            <row ref="forecast-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-3">
            @foreach ($this->kpis() as $kpi)
                <column class="flex-1 rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                    <text font="medium" class="{{ $overline }}">{{ $kpi['label'] }}</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="mt-[6] text-[21] tracking-tight text-theme-on-surface">{{ $kpi['value'] }}</text>
                    <text class="mt-1 text-xs text-theme-on-surface-variant">{{ $kpi['hint'] }}</text>
                </column>
            @endforeach
        </row>
        <row class="w-full gap-3">
            <column class="flex-1 rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                <text font="medium" class="{{ $overline }}">Tendance</text>
                <row class="mt-[6] items-center gap-2">
                    <column class="h-[30] w-[30] items-center justify-center rounded-full bg-theme-{{ $trend['tone'] === 'primary' ? 'primary-soft' : $trend['tone'].'-soft' }}">
                        <native:icon :ios="$trend['up'] === false ? Ios::ArrowDownRight : ($trend['up'] ? Ios::ArrowUpRight : Ios::ArrowRight)" :android="$trend['up'] === false ? AndroidOutlined::TrendingDown : ($trend['up'] ? AndroidOutlined::TrendingUp : AndroidOutlined::TrendingFlat)" :size="16" class="text-theme-{{ $trend['tone'] }}-fg" />
                    </column>
                    <text ref="forecast-trend" font="bold" class="text-lg text-theme-{{ $trend['tone'] }}-fg">{{ $trend['label'] }}</text>
                </row>
                <text class="mt-[6] text-xs text-theme-on-surface-variant">vs semaine précédente</text>
            </column>
            <row class="flex-1 items-center gap-[10] rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                <column class="flex-1">
                    <text font="medium" class="{{ $overline }}">Fiabilité</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" ref="forecast-confidence" font="bold" class="mt-[6] text-[21] text-theme-on-surface">{{ $confidence }} %</text>
                    <text class="mt-1 text-xs text-theme-on-surface-variant">confiance moyenne</text>
                </column>
                <native:lumexio-chart
                    type="donut"
                    :labels="['Confiance', '']"
                    :series="[['data' => [$confidence, max(0, 100 - $confidence)]]]"
                    :palette="[$lowConfidence ? 'theme:warning' : 'theme:primary', 'theme:surface-variant']"
                    :legend="false"
                    :inner-radius="0.68"
                    total-label=""
                    center-text=" "
                    a11y-label="Fiabilité {{ $confidence }} %"
                    class="h-[56] w-[56]"
                />
            </row>
        </row>

        @if ($lowConfidence)
            <row ref="forecast-low-confidence" class="w-full items-start gap-[10] rounded-[14] bg-theme-warning-soft px-[14] py-3">
                <native:icon :ios="Ios::ExclamationmarkTriangle" :android="AndroidOutlined::Warning" :size="18" class="text-theme-warning-fg" />
                <text font="medium" class="flex-1 text-[13] leading-[18px] text-theme-warning-fg">Fiabilité faible : les données historiques sont limitées ou irrégulières. Les prévisions peuvent varier.</text>
            </row>
        @endif

        <column ref="forecast-revenue" class="{{ $card }} p-4">
            <text font="semibold" class="text-base text-theme-on-surface">Prévision du chiffre d'affaires</text>
            <row class="mt-[6] gap-[14]">
                <row class="items-center gap-[6]">
                    <column class="h-[3] w-[14] rounded-[2] bg-theme-chart" />
                    <text class="text-xs text-theme-ink-muted">CA réel</text>
                </row>
                <row class="items-center gap-[6]">
                    <row class="w-[14] gap-[2]">
                        <column class="h-[3] w-[6] rounded-[2] bg-theme-warning" />
                        <column class="h-[3] w-[6] rounded-[2] bg-theme-warning" />
                    </row>
                    <text class="text-xs text-theme-ink-muted">CA prévu</text>
                </row>
            </row>
            @if ($revenueChart['labels'] !== [])
                <native:lumexio-chart
                    ref="forecast-chart"
                    type="line"
                    :labels="$revenueChart['labels']"
                    :series="$revenueChart['series']"
                    :focus="$revenueChart['today']"
                    :marker="$revenueChart['today']"
                    :unit="' '.Money::symbol()"
                    :axis="false"
                    :legend="false"
                    a11y-label="Chiffre d'affaires réel et prévu ; prévision à 30 jours : {{ Money::format($summary['forecast_30d'] ?? 0, 0) }}"
                    class="w-full h-[170] mt-[14]"
                />
                <row class="w-full mt-[6] justify-between">
                    @foreach ($revenueChart['ticks'] as $tick)
                        <text font="{{ $tick['today'] ? 'bold' : 'default' }}" class="text-[11] {{ $tick['today'] ? 'text-theme-on-surface' : 'text-theme-on-surface-variant' }}">{{ $tick['label'] }}</text>
                    @endforeach
                </row>
                <text class="mt-[10] text-xs text-theme-on-surface-variant">Glissez sur la courbe pour lire une date.</text>
            @else
                <text class="mt-3 text-sm text-theme-on-surface-variant">Pas encore assez d'historique pour prévoir le chiffre d'affaires.</text>
            @endif
        </column>

        <column class="w-full">
            <row class="w-full mb-[10] items-end justify-between">
                <text font="semibold" class="text-base text-theme-on-surface">Évènements</text>
            </row>
            @if ($this->eventCards() !== [])
                <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
                    <row class="gap-[10] pt-[2] pb-[6]">
                        @foreach ($this->eventCards() as $event)
                            <row class="items-center gap-[10] rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm py-[10] pl-[10] pr-[14]">
                                <column class="w-[40] rounded-[9] border border-theme-outline">
                                    <column class="w-full items-center rounded-[8] py-[2] {{ $fill($event['color']) }}">
                                        <text font="bold" class="text-[9] tracking-wider text-white">{{ $event['month'] }}</text>
                                    </column>
                                    <column class="w-full items-center pt-[1] pb-[2]">
                                        <text font="bold" class="text-base text-theme-on-surface">{{ $event['day'] }}</text>
                                    </column>
                                </column>
                                <column class="gap-0">
                                    <text font="semibold" class="text-sm text-theme-on-surface">{{ $event['name'] }}</text>
                                    <text class="text-xs text-theme-on-surface-variant">{{ $event['when'] }}</text>
                                </column>
                            </row>
                        @endforeach
                    </row>
                </scroll-view>
            @else
                <text class="text-sm text-theme-on-surface-variant">Aucun évènement à venir.</text>
            @endif
        </column>

        <column ref="forecast-seasonality" class="{{ $card }} p-4">
            <text font="semibold" class="text-base text-theme-on-surface">Saisonnalité des ventes</text>
            <column class="w-full mt-3">
                @include('native.partials.segmented', [
                    'ref' => 'forecast-heatmap-metric',
                    'options' => array_values(Forecasts::HEATMAP_METRICS),
                    'selected' => $heatmapMetric,
                    'method' => 'setHeatmapMetric',
                    'height' => 32,
                ])
            </column>
            <column class="w-full mt-[14] gap-[3]">
                <row class="w-full gap-[3]">
                    <column class="w-[26]" />
                    @foreach ($heatmap['months'] as $month)
                        <text class="flex-1 text-center text-[9] text-theme-on-surface-variant">{{ $month }}</text>
                    @endforeach
                </row>
                @foreach ($heatmap['rows'] as $row)
                    <row class="w-full items-center gap-[3]">
                        <text class="w-[26] text-[10] text-theme-on-surface-variant">{{ $row['day'] }}</text>
                        @foreach ($row['cells'] as $level)
                            <column class="flex-1 aspect-square rounded-[4] bg-theme-heat-{{ $level }}" />
                        @endforeach
                    </row>
                @endforeach
            </column>
            <row class="w-full mt-3 items-center justify-between">
                <text class="text-[11] text-theme-on-surface-variant">{{ $this->heatmapHint() }}</text>
                <row class="items-center gap-[3]">
                    <text class="text-[11] text-theme-on-surface-variant">Faible</text>
                    @foreach (range(1, 5) as $level)
                        <column class="h-[10] w-[10] rounded-[3] bg-theme-heat-{{ $level }}" />
                    @endforeach
                    <text class="text-[11] text-theme-on-surface-variant">Pic</text>
                </row>
            </row>
        </column>

        <column ref="forecast-product" class="{{ $card }} p-4">
            <text font="semibold" class="text-base text-theme-on-surface">Prévision par produit</text>
            <text class="mt-[2] text-xs text-theme-on-surface-variant">CA réel + prévision avec bande de confiance</text>
            <row class="w-full h-[42] mt-3 items-center gap-2 rounded-[10] border border-theme-outline bg-theme-surface pl-3 pr-3">
                <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
                <native:bare-text-input ref="forecast-product-search" native:model.debounce.400ms="productSearch" :placeholder="$selectedProductName ?? 'Rechercher un produit...'" a11y-label="Rechercher un produit" class="flex-1 text-sm" />
            </row>
            @if ($productResults !== [])
                <column class="w-full mt-[6] rounded-xl border border-theme-outline bg-theme-surface">
                    @foreach ($productResults as $product)
                        <pressable ref="forecast-product-{{ $product['id'] }}" class="w-full px-3 py-[10]" @press="selectProduct({{ $product['id'] }})">
                            <text font="semibold" class="text-sm text-theme-on-surface">{{ $product['name'] }}</text>
                        </pressable>
                        @unless ($loop->last)
                            <column class="w-full h-[1] bg-theme-outline" />
                        @endunless
                    @endforeach
                </column>
            @endif
            @if ($productChart['labels'] !== [])
                <native:lumexio-chart
                    ref="forecast-product-chart"
                    type="line"
                    :labels="$productChart['labels']"
                    :series="$productChart['series']"
                    :marker="$productChart['today']"
                    :unit="' '.Money::symbol()"
                    :axis="false"
                    :grid="false"
                    :legend="false"
                    a11y-label="Ventes réelles et prévisions avec intervalle de confiance : {{ $selectedProductName }}"
                    class="w-full h-[110] mt-[14]"
                />
                <text class="mt-2 text-[11] leading-[15px] text-theme-on-surface-variant">Trait plein : ventes réelles · pointillés : prévision · zone teintée : intervalle de confiance.</text>
            @elseif ($selectedProductId !== null)
                <text class="mt-3 text-sm text-theme-on-surface-variant">Aucune prévision disponible pour ce produit.</text>
            @endif
        </column>

        <column ref="forecast-products" class="{{ $card }} px-4 pt-4 pb-1">
            <text font="semibold" class="text-base text-theme-on-surface">Par produit · 30 jours</text>
            <row class="w-full mt-[10] gap-2 py-2">
                <text font="semibold" class="flex-1 text-[11] uppercase tracking-wider text-theme-on-surface-variant">Produit</text>
                <text font="semibold" class="w-[70] text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Qté</text>
                <text font="semibold" class="w-[80] text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">CA prévu</text>
            </row>
            <column class="w-full h-[1] bg-theme-outline" />
            @forelse ($this->productRows() as $product)
                <pressable class="w-full py-[11]" @navigate="'/stock/item/product/'.$product['id']">
                    <row class="w-full items-center gap-2">
                        <text font="semibold" class="flex-1 text-[13] text-theme-on-surface" :max-lines="1">{{ $product['name'] }}</text>
                        <text class="w-[70] text-right text-[13] text-theme-ink-muted">{{ $product['quantity'] }}</text>
                        <text font="bold" class="w-[80] text-right text-[13] text-theme-on-surface">{{ $product['revenue'] }}</text>
                    </row>
                </pressable>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @empty
                <text class="py-3 text-sm text-theme-on-surface-variant">Aucune prévision produit pour le moment.</text>
            @endforelse
        </column>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
