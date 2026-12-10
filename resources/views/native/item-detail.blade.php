{{--
    `back` (show-navigation-icon) IS required here, despite this screen only
    ever being reached via navigate() (i.e. always pushed). Source-verified
    (no on-device test — no simulator in this environment):

    - NativeRootStackRenderer.swift only draws a manual back chevron when
      `showBack && isRoot` — pushed levels (`isRoot == false`) get the
      chevron for free from SwiftUI's own NavigationStack, no prop needed.
    - BUT this screen is a top-level route with NO NativeLayout, so it
      publishes its own `native_root_stack` sentinel — a DIFFERENT
      NavigationStack from the tab it was pushed from (Stock, which
      renders via `native_root_tabs` + PerTabNavigationCoordinator).
    - NativeElementBridge.swift explicitly resets the singleton
      NavigationCoordinator (`isFreshStackMount` → `NavigationCoordinator
      .shared.reset()`) every time the root sentinel TYPE changes to
      `native_root_stack` from something else (tabs, WebView, nothing) —
      not just on the app's first-ever publish. Since this screen is
      always reached FROM the tabs chrome (Stock), every navigation here
      is a fresh stack mount: `rootUri` gets cleared, then
      NavigationCoordinator.swift's `receive()` seeds it from the very
      next uri it gets — ItemDetail's own. So this screen is `isRoot:
      true` on ITS stack on every visit, even though PHP's router
      considers it "pushed".
    - `isRoot: true` + `back` unset (defaults false) => NO chevron at all
      and no way back. Hence: explicit `back` here.
--}}
<top-bar title="{{ $item['name'] ?? 'Détail' }}" back />

<refreshable @refresh="loadHistory">
<column fill class="bg-theme-background gap-4 p-4">
    @if ($lastApiError)
        <row ref="item-detail-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
            <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
        </row>
    @endif

    <column class="w-full gap-1">
        <text class="text-2xl text-theme-on-background" font="heading">{{ $item['name'] }}</text>
        @if (filled($item['reference'] ?? null))
            <text class="text-sm text-theme-on-surface-variant">{{ $item['reference'] }}</text>
        @endif
    </column>

    <row class="w-full gap-3">
        <column class="flex-1 gap-2 rounded-[28] bg-theme-primary p-4">
            <text class="text-xs font-medium text-theme-on-primary">Stock actuel</text>
            @if ($this->tracksStock())
                <text ref="item-stock" class="text-3xl text-theme-secondary" font="heading">{{ $item['quantity'] }}</text>
            @else
                <text ref="item-stock-untracked" class="text-lg text-theme-secondary" font="heading-bold">Non suivi</text>
            @endif
        </column>
        <column class="flex-1 gap-2 rounded-[28] bg-theme-surface p-4">
            <text class="text-xs font-medium text-theme-on-surface-variant">Seuil d'alerte</text>
            <text class="text-3xl text-theme-on-surface" font="heading">{{ $item['low_stock_threshold'] }}</text>
        </column>
    </row>

    <column class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
        @if (! empty($item['supplier_name']))
            <row class="w-full justify-between">
                <text class="text-sm text-theme-on-surface-variant">Fournisseur</text>
                <text class="text-sm text-theme-on-surface">{{ $item['supplier_name'] }}</text>
            </row>
        @endif
        @if (array_key_exists('supplier_lead_time_days', $item))
            <row class="w-full justify-between">
                <text class="text-sm text-theme-on-surface-variant">Délai fournisseur</text>
                <text ref="item-lead-time" class="text-sm text-theme-on-surface">
                    {{ $item['supplier_lead_time_days'] }} j{{ ($item['lead_time_follows_supplier'] ?? false) ? ' (délai du fournisseur)' : '' }}
                </text>
            </row>
        @endif
        @if (! empty($item['min_order_quantity']))
            <row class="w-full justify-between">
                <text class="text-sm text-theme-on-surface-variant">Minimum de commande</text>
                <text ref="item-min-order" class="text-sm text-theme-on-surface">{{ $item['min_order_quantity'] }}</text>
            </row>
        @endif
        @if (! empty($item['pack_size']))
            <row class="w-full justify-between">
                <text class="text-sm text-theme-on-surface-variant">Lot (conditionnement)</text>
                <text ref="item-pack-size" class="text-sm text-theme-on-surface">{{ $item['pack_size'] }}</text>
            </row>
        @endif
        @if (! empty($item['category_name']))
            <row class="w-full justify-between">
                <text class="text-sm text-theme-on-surface-variant">Catégorie</text>
                <text class="text-sm text-theme-on-surface">{{ $item['category_name'] }}</text>
            </row>
        @endif
        @if (! empty($item['recommended_reorder_quantity']))
            <row class="w-full justify-between">
                <text class="text-sm text-theme-on-surface-variant">Réappro recommandé</text>
                <text class="text-sm text-theme-on-surface">{{ $item['recommended_reorder_quantity'] }} avant le {{ $item['recommended_reorder_date'] }}</text>
            </row>
        @endif
    </column>

    @if (count($historyQuantities) > 0)
        <column class="w-full gap-3 rounded-3xl bg-theme-surface p-4">
            <text class="text-xl text-theme-on-surface" font="heading">Historique du stock</text>
            @if ($selectedBarIndex !== null)
                <text ref="stock-history-chart-tooltip" class="text-sm text-theme-on-surface-variant">
                    {{ $historyLabels[$selectedBarIndex] ?? '' }} — {{ $historyQuantities[$selectedBarIndex] ?? '—' }} en stock
                </text>
            @endif
            <canvas class="w-full h-[80]">
                <row class="w-full h-full items-end justify-between gap-1">
                    @foreach ($historyQuantities as $value)
                        <rect ref="stock-history-chart-bar-{{ $loop->index }}" class="flex-1 rounded-sm {{ $selectedBarIndex === $loop->index ? 'bg-theme-primary' : 'bg-theme-success/70' }}" height="{{ $this->barHeight($value) }}" a11y-label="{{ $historyLabels[$loop->index] ?? '' }} — {{ $value ?? 'pas de relevé' }} en stock" @press="selectBar({{ $loop->index }})" />
                    @endforeach
                </row>
            </canvas>

            @if ($totals !== null)
                <row ref="stock-history-totals" class="w-full justify-between">
                    <column class="items-start gap-1">
                        <text class="text-xs text-theme-on-surface-variant">Début</text>
                        <text class="text-base text-theme-on-surface" font="heading-bold">{{ $totals['opening_quantity'] ?? '—' }}</text>
                    </column>
                    <column class="items-start gap-1">
                        <text class="text-xs text-theme-on-surface-variant">Vendu</text>
                        <text ref="stock-history-total-sold" class="text-base text-theme-on-surface" font="heading-bold">{{ $totals['quantity_sold'] ?? 0 }}</text>
                    </column>
                    <column class="items-start gap-1">
                        <text class="text-xs text-theme-on-surface-variant">Réassort</text>
                        <text ref="stock-history-total-restock" class="text-base text-theme-on-surface" font="heading-bold">{{ $totals['restocked_quantity'] ?? 0 }}</text>
                    </column>
                    <column class="items-start gap-1">
                        <text class="text-xs text-theme-on-surface-variant">Autres sorties</text>
                        <text class="text-base text-theme-on-surface" font="heading-bold">{{ $totals['other_out_quantity'] ?? 0 }}</text>
                    </column>
                    <column class="items-start gap-1">
                        <text class="text-xs text-theme-on-surface-variant">Fin</text>
                        <text class="text-base text-theme-on-surface" font="heading-bold">{{ $totals['closing_quantity'] ?? '—' }}</text>
                    </column>
                </row>
                <text class="text-xs text-theme-on-surface-variant">Solde net déduit du stock de chaque jour : inclut corrections d'inventaire et annulations.</text>
            @endif

            @foreach ($this->movementDays() as $day)
                <column ref="stock-history-day-{{ $day['date'] }}" class="w-full gap-1 rounded-2xl bg-theme-surface-variant px-3 py-[10]">
                    <row class="w-full justify-between">
                        <text class="text-sm font-semibold text-theme-on-surface">{{ $day['date_formatted'] }}{{ ($day['is_today'] ?? false) ? ' (en cours)' : '' }}</text>
                        <text class="text-sm text-theme-on-surface">{{ $day['opening_quantity'] ?? '—' }} → {{ $day['closing_quantity'] ?? '—' }}</text>
                    </row>
                    <text class="text-xs text-theme-on-surface-variant">
                        Vendu {{ $day['quantity_sold'] ?? 0 }}@if (($day['restocked_quantity'] ?? 0) > 0) · Réassort +{{ $day['restocked_quantity'] }}@endif @if (($day['other_out_quantity'] ?? 0) > 0) · Autres sorties −{{ $day['other_out_quantity'] }}@endif
                    </text>
                    @foreach ($day['receptions'] ?? [] as $reception)
                        @if ($this->canOpenSupplierOrders())
                            <pressable ref="stock-history-reception-{{ $reception['public_id'] }}" class="w-full" @press="openReception('{{ $reception['public_id'] }}')">
                                <text class="text-xs font-semibold text-theme-on-surface">Commande fournisseur reçue : {{ $reception['reference'] }}</text>
                            </pressable>
                        @else
                            <text class="text-xs text-theme-on-surface">Commande fournisseur reçue : {{ $reception['reference'] }}</text>
                        @endif
                    @endforeach
                </column>
            @endforeach
        </column>
    @endif

    @if ($this->canEdit())
        <column class="w-full gap-3 rounded-3xl bg-theme-surface p-4">
            <text class="text-xl text-theme-on-surface" font="heading">Modifier</text>

            <row class="w-full items-end gap-2">
                <column class="flex-1">
                    <outlined-text-input ref="threshold-input" native:model="thresholdInput" label="Seuil d'alerte" keyboard="number" />
                </column>
                <button ref="save-threshold" variant="secondary" @press="saveThreshold">Enregistrer</button>
            </row>

            <row class="w-full items-end gap-2">
                <column class="flex-1">
                    <outlined-text-input ref="lead-time-input" native:model="leadTimeInput" label="Délai fournisseur (jours)" placeholder="Délai du fournisseur" keyboard="number" />
                </column>
                <button ref="save-lead-time" variant="secondary" @press="saveLeadTime">Enregistrer</button>
            </row>
            <text class="text-xs text-theme-on-surface-variant">Vide : délai du fournisseur, sinon 15 jours.</text>

            <row class="w-full items-end gap-2">
                <column class="flex-1">
                    <outlined-text-input ref="min-order-input" native:model="minOrderQuantityInput" label="Minimum de commande" keyboard="number" />
                </column>
                <column class="flex-1">
                    <outlined-text-input ref="pack-size-input" native:model="packSizeInput" label="Lot (conditionnement)" keyboard="number" />
                </column>
            </row>
            <button ref="save-order-terms" variant="secondary" @press="saveOrderTerms">Enregistrer les conditions</button>
            <text class="text-xs text-theme-on-surface-variant">La quantité suggérée au réassort est relevée au minimum et arrondie au lot supérieur.</text>
        </column>
    @elseif ($item['type'] !== 'product')
        <text ref="variant-readonly-note" class="text-sm text-theme-on-surface-variant">
            Le seuil, le délai et les conditions de commande se règlent sur le produit, pas sur la déclinaison.
        </text>
    @endif
</column>
</refreshable>
