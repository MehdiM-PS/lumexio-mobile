@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $chart = $depletion['aggregate_chart'] ?? ['labels' => [], 'quantity' => [], 'sold' => []];
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Stock</text>

        @include('native.partials.stock-sections', ['active' => 'trends'])

        @if ($lastApiError)
            <row ref="stock-trends-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            <row class="w-full gap-[10]">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3">
                        <text class="text-[11] text-theme-on-surface-variant">{{ $kpi['label'] }}</text>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-{{ $kpi['tone'] }}">{{ $kpi['value'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if (count($chart['labels']) > 1)
            <column ref="stock-trends-chart" class="{{ $card }} p-4">
                <text font="semibold" class="text-base text-theme-on-surface">Stock et ventes</text>
                <row class="mt-[6] gap-[14]">
                    <row class="items-center gap-[6]">
                        <column class="h-[3] w-[14] rounded-[2] bg-theme-chart" />
                        <text class="text-xs text-theme-ink-muted">Unités en stock</text>
                    </row>
                    <row class="items-center gap-[6]">
                        <column class="h-[3] w-[14] rounded-[2] bg-theme-warning" />
                        <text class="text-xs text-theme-ink-muted">Unités vendues</text>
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

        <column ref="stock-trends-fastest" class="{{ $card }} px-4 pt-4 pb-[6]">
            <text font="semibold" class="text-base text-theme-on-surface">Écoulement le plus rapide</text>
            @forelse ($this->fastest() as $product)
                <pressable class="w-full py-[11]" @navigate="'/stock/item/product/'.$product['id']">
                    <row class="w-full justify-between gap-2">
                        <text font="semibold" class="flex-1 text-sm text-theme-on-surface" :max-lines="1">{{ $product['name'] }}</text>
                        <text font="bold" class="text-sm {{ $product['days'] <= 7 ? 'text-theme-danger-fg' : 'text-theme-warning-fg' }}">{{ $product['days'] }} j</text>
                    </row>
                    <text class="mt-[2] text-xs text-theme-on-surface-variant">{{ $product['meta'] }}</text>
                    <row class="w-full h-[5] mt-[7] rounded-full bg-theme-surface-variant">
                        @include('native.partials.bar-fill', ['percent' => max(2, $product['percent']), 'class' => 'h-full rounded-full '.($product['days'] <= 7 ? 'bg-theme-destructive' : 'bg-theme-warning')])
                    </row>
                </pressable>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @empty
                <text class="py-3 text-sm text-theme-on-surface-variant">Aucun produit en voie de rupture.</text>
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
