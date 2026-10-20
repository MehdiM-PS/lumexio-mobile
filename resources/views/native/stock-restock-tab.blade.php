<refreshable fill @refresh="refresh">
    <column fill class="bg-theme-background gap-3 p-4">
        @if ($lastApiError)
            <row ref="restock-error" class="w-full items-center gap-2 rounded-lg bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        <outlined-text-input ref="restock-search" native:model.debounce.400ms="search" label="Rechercher" placeholder="Nom, référence ou fournisseur" />

        <scroll-view horizontal>
            <row class="gap-2">
                @foreach (\App\NativeComponents\StockRestockTab::URGENCIES as $key => $label)
                    <pressable
                        ref="restock-urgency-{{ $key }}"
                        class="rounded-full border px-4 py-[8] {{ $urgency === $key ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface border-theme-outline' }}"
                        @press="setUrgency('{{ $key }}')"
                    >
                        <text class="text-sm {{ $urgency === $key ? 'text-theme-on-primary' : 'text-theme-on-surface' }}">{{ $label }}</text>
                    </pressable>
                @endforeach
            </row>
        </scroll-view>

        <column class="w-full gap-2">
            @forelse ($suggestions as $i => $item)
                <column
                    ref="restock-item-{{ $i }}"
                    class="w-full gap-1 rounded-lg border border-theme-outline bg-theme-surface px-4 py-[12]"
                >
                    <row class="w-full justify-between items-center">
                        <text ref="restock-item-{{ $i }}-name" class="flex-1 text-sm font-semibold text-theme-on-surface">{{ $item['name'] }}</text>
                        @if ($item['commander_maintenant'])
                            <badge label="Commander" variant="destructive" />
                        @endif
                    </row>
                    @if ($item['reference'])
                        <text class="text-xs text-theme-on-surface-variant">Réf. {{ $item['reference'] }}</text>
                    @endif
                    @if ($item['supplier_name'])
                        <text class="text-xs text-theme-on-surface-variant">{{ $item['supplier_name'] }}</text>
                    @endif
                    <row class="w-full justify-between">
                        <text class="text-sm text-theme-on-surface-variant">Stock : {{ $item['current_stock'] }}</text>
                        <text class="text-sm text-theme-on-surface-variant">
                            @if ($item['days_until_stockout'] !== null)
                                Rupture dans {{ $item['days_until_stockout'] }} j
                            @else
                                Pas de rupture prévue
                            @endif
                        </text>
                    </row>
                    <row class="w-full justify-between">
                        <text class="text-sm font-semibold text-theme-on-surface">À commander : {{ $item['recommended_reorder_quantity'] }}</text>
                        @if ($item['unit_cost'] !== null)
                            <text class="text-sm text-theme-on-surface-variant">{{ \App\Support\Money::format($item['unit_cost'] * $item['recommended_reorder_quantity'], 2) }}</text>
                        @endif
                    </row>
                </column>
            @empty
                @if (! $lastApiError)
                    <text ref="restock-empty" class="text-sm text-theme-on-surface-variant">Aucun produit à réapprovisionner.</text>
                @endif
            @endforelse
        </column>
    </column>
</refreshable>
