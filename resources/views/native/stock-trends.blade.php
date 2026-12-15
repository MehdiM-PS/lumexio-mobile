@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    $chart = $depletion['aggregate_chart'] ?? ['labels' => [], 'quantity' => [], 'sold' => []];
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Stock'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.stock-sections', ['active' => 'trends'])

        @if ($lastApiError)
            <row ref="stock-trends-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                        <text font="semibold" class="text-[13] text-theme-on-surface-variant" :max-lines="1">{{ $kpi['label'] }}</text>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-{{ $kpi['tone'] }}" :max-lines="1" min-scale="0.6">{{ $kpi['value'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if (count($chart['labels']) > 1)
            @include('native.partials.section-header', ['title' => 'Stock et ventes'])
            <column ref="stock-trends-chart" class="{{ $card }} p-4">
                <row class="gap-[14]">
                    <row class="items-center gap-[6]">
                        <column class="h-[3] w-[14] rounded-[2] bg-theme-chart" />
                        <text class="text-[13] text-theme-ink-muted">Unités en stock</text>
                    </row>
                    <row class="items-center gap-[6]">
                        <column class="h-[3] w-[14] rounded-[2] bg-theme-warning" />
                        <text class="text-[13] text-theme-ink-muted">Unités vendues</text>
                    </row>
                </row>
                <native:lumexio-chart
                    type="line"
                    :labels="$chart['labels']"
                    :series="[
                        ['name' => 'Unités en stock', 'data' => $chart['quantity'], 'color' => 'theme:chart', 'fill' => true],
                        ['name' => 'Unités vendues', 'data' => $chart['sold'], 'color' => 'theme:warning'],
                    ]"
                    :axis="false"
                    :legend="false"
                    a11y-label="Évolution des unités en stock et vendues"
                    class="w-full h-[160] mt-3"
                />
            </column>
        @endif

        @include('native.partials.section-header', ['title' => 'Écoulement le plus rapide'])
        <column ref="stock-trends-fastest" class="{{ $card }}">
            @forelse ($this->fastest() as $product)
                @unless ($loop->first)
                    <column class="h-[1] ml-4 bg-theme-outline" />
                @endunless
                <pressable class="w-full px-4 py-[11]" @navigate="'/stock/item/product/'.$product['id']" a11y-label="{{ $product['name'] }}, {{ $product['days'] }} jours">
                    <row class="w-full items-center justify-between gap-2">
                        <text font="medium" class="flex-1 text-[16] text-theme-on-surface" :max-lines="1">{{ $product['name'] }}</text>
                        <text font="semibold" class="text-[15] {{ $product['days'] <= 7 ? 'text-theme-danger-fg' : 'text-theme-warning-fg' }}">{{ $product['days'] }} j</text>
                    </row>
                    <text class="mt-[2] text-[13] text-theme-on-surface-variant">{{ $product['meta'] }}</text>
                    <row class="w-full h-[5] mt-[7] rounded-full bg-theme-surface-variant">
                        @include('native.partials.bar-fill', ['percent' => max(2, $product['percent']), 'class' => 'h-full rounded-full '.($product['days'] <= 7 ? 'bg-theme-destructive' : 'bg-theme-warning')])
                    </row>
                </pressable>
            @empty
                <text class="p-4 text-[15] text-theme-on-surface-variant">Aucun produit en voie de rupture.</text>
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
