<refreshable fill @refresh="refresh">
    <column fill class="bg-theme-background gap-3 p-4">
        @if ($lastApiError)
            <row ref="stock-alerts-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-3">
            <column class="flex-1 gap-2 rounded-[28] bg-theme-primary p-4">
                <text class="text-xs font-medium text-theme-on-primary">Suivis</text>
                <text ref="stat-total" class="text-3xl text-theme-secondary" font="heading">{{ $stats['total'] }}</text>
            </column>
            <column class="flex-1 gap-2 rounded-[28] bg-[#D4F25C] p-4">
                <text class="text-xs font-medium text-[#2C3509]">Stock bas</text>
                <text ref="stat-low-stock" class="text-3xl text-[#17170F]" font="heading">{{ $stats['low_stock'] }}</text>
            </column>
            <column class="flex-1 gap-2 rounded-[28] bg-[#FF6B4A] p-4">
                <text class="text-xs font-medium text-[#3B140B]">Rupture</text>
                <text ref="stat-out-of-stock" class="text-3xl text-[#17170F]" font="heading">{{ $stats['out_of_stock'] }}</text>
            </column>
        </row>

        @if ($valuation !== null)
            <text ref="stock-valuation" class="text-sm text-theme-on-surface-variant">
                Valeur du stock : {{ \App\Support\Money::format($valuation['total_value'] ?? 0, null, 0) }} · {{ number_format($valuation['total_quantity'] ?? 0, 0, ',', ' ') }} unités
            </text>
        @endif

        <row class="w-full gap-2">
            <chip ref="chip-filter-all" label="Tous" :selected="$filter === 'all'" @change="setFilter('all')" />
            <chip ref="chip-filter-low" label="Stock bas" :selected="$filter === 'low'" @change="setFilter('low')" />
            <chip ref="chip-filter-out" label="Rupture" :selected="$filter === 'out'" @change="setFilter('out')" />
        </row>

        <column class="w-full gap-2">
            @forelse ($items as $item)
                <pressable
                    ref="low-stock-{{ $item['type'] }}-{{ $item['id'] }}"
                    class="w-full items-start gap-1 rounded-2xl bg-theme-surface px-4 py-[12]"
                    @press="select('{{ $item['type'] }}', {{ $item['id'] }})"
                >
                    <text class="text-base font-semibold text-theme-on-surface">{{ $item['name'] }}</text>
                    <row class="w-full justify-between">
                        <text class="text-sm text-theme-on-surface-variant">{{ $item['reference'] ?? '' }}</text>
                        <text class="text-sm font-semibold {{ $item['quantity'] <= 0 ? 'text-theme-destructive' : 'text-theme-accent' }}">
                            {{ $item['quantity'] }} / {{ $item['low_stock_threshold'] }}
                        </text>
                    </row>
                </pressable>
            @empty
                @if (! $lastApiError)
                    <text ref="stock-alerts-empty" class="text-sm text-theme-on-surface-variant">Aucun produit en stock bas.</text>
                @endif
            @endforelse

            @if ($currentPage < $lastPage)
                <button ref="stock-alerts-load-more" variant="ghost" size="sm" @press="loadMore">Charger plus</button>
            @endif
        </column>
    </column>
</refreshable>
