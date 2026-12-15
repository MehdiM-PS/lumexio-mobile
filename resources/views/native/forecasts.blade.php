@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\Forecasts')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    $overline = 'text-[13] text-theme-on-surface-variant';
    $confidence = $this->confidence();
    $lowConfidence = $confidence > 0 && $confidence < 60;
    $trend = $this->trend();
    $revenueChart = $this->revenueChart();
    $productChart = $this->productChart();
    $heatmap = $this->heatmap();
    $fill = fn (string $color) => str_starts_with($color, 'theme:') ? 'bg-theme-'.substr($color, 6) : "bg-[{$color}]";
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Prévisions'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">Anticipez votre demande et optimisez vos stocks.</text>

        @if ($lastApiError)
            <row ref="forecast-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-3">
            @foreach ($this->kpis() as $kpi)
                <column class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                    <text font="semibold" class="{{ $overline }}" :max-lines="1">{{ $kpi['label'] }}</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpi['value'] }}</text>
                    <text class="mt-[2] text-[13] text-theme-on-surface-variant">{{ $kpi['hint'] }}</text>
                </column>
            @endforeach
        </row>
        <row class="w-full gap-3">
            <column class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                <text font="semibold" class="{{ $overline }}">Tendance</text>
                <row class="mt-[6] items-center gap-2">
                    <column class="h-[30] w-[30] items-center justify-center rounded-full bg-theme-{{ $trend['tone'] === 'primary' ? 'primary-soft' : $trend['tone'].'-soft' }}">
                        <native:icon :ios="$trend['up'] === false ? Ios::ArrowDownRight : ($trend['up'] ? Ios::ArrowUpRight : Ios::ArrowRight)" :android="$trend['up'] === false ? AndroidOutlined::TrendingDown : ($trend['up'] ? AndroidOutlined::TrendingUp : AndroidOutlined::TrendingFlat)" :size="16" class="text-theme-{{ $trend['tone'] }}-fg" />
                    </column>
                    <text ref="forecast-trend" font="display" class="text-[20] tracking-tight text-theme-{{ $trend['tone'] }}-fg">{{ $trend['label'] }}</text>
                </row>
                <text class="mt-[6] text-[13] text-theme-on-surface-variant">vs semaine précédente</text>
            </column>
            <row class="flex-1 items-center gap-[10] rounded-[20] bg-theme-surface p-[14]">
                <column class="flex-1">
                    <text font="semibold" class="{{ $overline }}">Fiabilité</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" ref="forecast-confidence" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface">{{ $confidence }} %</text>
                    <text class="mt-[2] text-[13] text-theme-on-surface-variant">confiance moyenne</text>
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
            <row ref="forecast-low-confidence" class="w-full items-start gap-3 rounded-[22] bg-theme-warning-soft p-4">
                <native:icon :ios="Ios::ExclamationmarkTriangleFill" :android="AndroidOutlined::Warning" :size="18" class="text-theme-warning-fg" />
                <text class="flex-1 text-[15] leading-[20px] text-theme-warning-fg">Fiabilité faible : les données historiques sont limitées ou irrégulières. Les prévisions peuvent varier.</text>
            </row>
        @endif

        @include('native.partials.section-header', ['title' => 'Chiffre d’affaires prévu'])
        <column ref="forecast-revenue" class="{{ $card }} p-4">
            <row class="gap-[14]">
                <row class="items-center gap-[6]">
                    <column class="h-[3] w-[14] rounded-[2] bg-theme-chart" />
                    <text class="text-[13] text-theme-ink-muted">CA réel</text>
                </row>
                <row class="items-center gap-[6]">
                    <row class="w-[14] gap-[2]">
                        <column class="h-[3] w-[6] rounded-[2] bg-theme-warning" />
                        <column class="h-[3] w-[6] rounded-[2] bg-theme-warning" />
                    </row>
                    <text class="text-[13] text-theme-ink-muted">CA prévu</text>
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
                <text class="mt-[10] text-[13] text-theme-on-surface-variant">Glissez sur la courbe pour lire une date.</text>
            @else
                <text class="mt-3 text-[15] text-theme-on-surface-variant">Pas encore assez d'historique pour prévoir le chiffre d'affaires.</text>
            @endif
        </column>

        <column class="w-full">
            @include('native.partials.section-header', ['title' => 'Évènements'])
            @if ($this->eventCards() !== [])
                <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-2">
                    <row class="gap-[10]">
                        @foreach ($this->eventCards() as $event)
                            <row class="items-center gap-3 rounded-[20] bg-theme-surface py-[10] pl-[10] pr-4">
                                <column class="w-[42] rounded-[10] bg-theme-surface-variant">
                                    <column class="w-full items-center rounded-t-[10] py-[2] {{ $fill($event['color']) }}">
                                        <text font="bold" class="text-[10] tracking-wider text-white">{{ $event['month'] }}</text>
                                    </column>
                                    <column class="w-full items-center pt-[1] pb-[3]">
                                        <text font="display" class="text-[17] text-theme-on-surface">{{ $event['day'] }}</text>
                                    </column>
                                </column>
                                <column class="gap-0">
                                    <text font="medium" class="text-[15] text-theme-on-surface">{{ $event['name'] }}</text>
                                    <text class="text-[13] text-theme-on-surface-variant">{{ $event['when'] }}</text>
                                </column>
                            </row>
                        @endforeach
                    </row>
                </scroll-view>
            @else
                <text class="mt-2 px-1 text-[15] text-theme-on-surface-variant">Aucun évènement à venir.</text>
            @endif
        </column>

        @include('native.partials.section-header', ['title' => 'Saisonnalité des ventes'])
        <column ref="forecast-seasonality" class="{{ $card }} p-4">
            <native:button-group ref="forecast-heatmap-metric" class="w-full" :options="array_values(Forecasts::HEATMAP_METRICS)" :value="$heatmapMetric" @change="setHeatmapMetric" a11y-label="Mesure de la saisonnalité" />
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
                <text class="text-[12] text-theme-on-surface-variant">{{ $this->heatmapHint() }}</text>
                <row class="items-center gap-[3]">
                    <text class="text-[11] text-theme-on-surface-variant">Faible</text>
                    @foreach (range(1, 5) as $level)
                        <column class="h-[10] w-[10] rounded-[3] bg-theme-heat-{{ $level }}" />
                    @endforeach
                    <text class="text-[11] text-theme-on-surface-variant">Pic</text>
                </row>
            </row>
        </column>

        @include('native.partials.section-header', ['title' => 'Prévision par produit'])
        <column ref="forecast-product" class="{{ $card }} p-4">
            <text class="text-[13] text-theme-on-surface-variant">CA réel et prévision, avec sa bande de confiance</text>
            <row class="w-full h-[40] mt-3 items-center gap-2 rounded-full bg-theme-surface-variant pl-3 pr-3">
                <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="16" class="text-theme-on-surface-variant" />
                <native:bare-text-input ref="forecast-product-search" native:model.debounce.400ms="productSearch" :placeholder="$selectedProductName ?? 'Rechercher un produit…'" a11y-label="Rechercher un produit" class="flex-1 text-[15]" />
            </row>
            @include('native.partials.loading-bar', ['busy' => $loadingProduct, 'ref' => 'forecast-product-loading', 'class' => 'mt-[6]'])
            @if ($productResults !== [])
                <column class="w-full mt-2 rounded-[16] bg-theme-surface-variant">
                    @foreach ($productResults as $product)
                        @unless ($loop->first)
                            <column class="h-[1] ml-4 bg-theme-outline" />
                        @endunless
                        <pressable ref="forecast-product-{{ $product['id'] }}" class="w-full px-4 py-[11]" @press="selectProduct({{ $product['id'] }})">
                            <text class="text-[16] text-theme-on-surface">{{ $product['name'] }}</text>
                        </pressable>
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
                <text class="mt-2 text-[12] leading-[16px] text-theme-on-surface-variant">Trait plein : ventes réelles · pointillés : prévision · zone teintée : intervalle de confiance.</text>
            @elseif ($selectedProductId !== null)
                <text class="mt-3 text-[15] text-theme-on-surface-variant">Aucune prévision disponible pour ce produit.</text>
            @endif
        </column>

        @include('native.partials.section-header', ['title' => 'Par produit · 30 jours'])
        <column ref="forecast-products" class="{{ $card }}">
            @forelse ($this->productRows() as $product)
                @unless ($loop->first)
                    <column class="h-[1] ml-4 bg-theme-outline" />
                @endunless
                <pressable class="w-full px-4 py-[11]" @navigate="'/stock/item/product/'.$product['id']" a11y-label="{{ $product['name'] }}, quantité prévue {{ $product['quantity'] }}, {{ $product['revenue'] }}">
                    <row class="w-full items-center gap-3">
                        <column class="flex-1 gap-0">
                            <text font="medium" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $product['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant">Quantité prévue : {{ $product['quantity'] }}</text>
                        </column>
                        <text font="display" class="text-[16] tracking-tight text-theme-on-surface">{{ $product['revenue'] }}</text>
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                    </row>
                </pressable>
            @empty
                <text class="p-4 text-[15] text-theme-on-surface-variant">Aucune prévision produit pour le moment.</text>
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
