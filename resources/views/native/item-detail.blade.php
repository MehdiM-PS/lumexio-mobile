@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\ItemDetail')
@php
    $status = $this->status();
    $daysLeft = $this->daysLeft();
    $isProduct = ($item['type'] ?? null) === 'product';
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $field = 'flex-1 py-3 px-[14] rounded-[10] border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
    $subtitle = collect([$item['category_name'] ?? null, $item['supplier_name'] ?? null])->filter()->implode(' · ');
@endphp
{{-- Pushed into a fresh native_root_stack, hence the explicit `back`
(see supplier-form.blade.php). --}}
<top-bar title="{{ $item['name'] ?? 'Détail' }}" back />

<refreshable fill @refresh="loadHistory">
    <column class="w-full px-5 pt-3 pb-6 gap-4">
        @if ($lastApiError)
            <row ref="item-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full items-center gap-[14]">
            <column class="h-[88] w-[88] items-center justify-center gap-1 rounded-3xl border border-theme-outline bg-theme-surface-variant" a11y-label="Photo du produit">
                <native:icon :ios="Ios::PhotoArtframe" :android="AndroidOutlined::Image" :size="26" class="text-theme-on-surface-variant" />
            </column>
            <column class="flex-1">
                <row class="w-full items-center gap-[6]">
                    @if ($this->tracksStock())
                        <row ref="item-status" class="items-center gap-[5] rounded-md bg-theme-{{ $status['soft'] }} px-2 py-[2]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $status['dot'] }}" />
                            <text font="semibold" class="text-xs text-theme-{{ $status['fg'] }}">{{ $status['label'] }}</text>
                        </row>
                    @else
                        <row ref="item-untracked" class="items-center rounded-md bg-theme-surface-variant px-2 py-[2]">
                            <text font="semibold" class="text-xs text-theme-ink-muted">Stock non suivi</text>
                        </row>
                    @endif
                    @if (filled($item['reference'] ?? null))
                        <text class="font-mono text-xs text-theme-on-surface-variant">{{ $item['reference'] }}</text>
                    @endif
                </row>
                <text ref="item-name" font="serif" class="mt-2 text-[28] leading-[1.05] tracking-tight text-theme-on-background">{{ $item['name'] ?? '' }}</text>
                @if ($subtitle !== '')
                    <text class="mt-1 text-[13] text-theme-ink-muted">{{ $subtitle }}</text>
                @endif
            </column>
        </row>

        @if (! $this->tracksStock())
            <column ref="item-untracked-note" class="w-full rounded-3xl bg-theme-surface-variant p-4">
                <text class="text-[13] leading-[19px] text-theme-ink-muted">La boutique ne suit pas le stock de ce produit : pas de prévision de rupture ni d'alerte de stock.</text>
            </column>
        @else
        <column ref="item-days-left" class="w-full rounded-3xl bg-theme-{{ $status['soft'] }} p-4">
            <row class="w-full items-center justify-between">
                <text font="semibold" class="text-xs uppercase tracking-wide text-theme-{{ $status['fg'] }}">Jours restants</text>
                <text font="semibold" class="text-xs text-theme-{{ $status['fg'] }}">{{ $daysLeft['orderBy'] }}</text>
            </row>
            <row class="mt-[6] items-end gap-2">
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[40] leading-none tracking-tight text-theme-{{ $status['fg'] }}">{{ $daysLeft['value'] }}</text>
                <text font="semibold" class="text-base text-theme-{{ $status['fg'] }}">jours</text>
            </row>
            <row class="w-full h-[6] mt-3 rounded-full bg-theme-{{ $status['dot'] }}/15">
                @if ($daysLeft['percent'] > 0)
                    @include('native.partials.bar-fill', ['percent' => $daysLeft['percent'], 'class' => 'h-full rounded-full bg-theme-'.($status['dot'])])
                @endif
            </row>
            <row class="w-full mt-[6] justify-between">
                <text class="text-[11] text-theme-{{ $status['fg'] }}">{{ $daysLeft['stockout'] }}</text>
                <text ref="item-lead-time" class="text-[11] text-theme-{{ $status['fg'] }}">{{ $daysLeft['leadTime'] }}</text>
            </row>
        </column>
        @endif

        @foreach (array_chunk($this->kpis(), 3) as $kpiRow)
            <row class="w-full gap-2">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm px-3 py-[10]">
                        <text class="h-[28] text-[11] leading-[14px] text-theme-on-surface-variant">{{ $kpi['label'] }}</text>
                        <text font="bold" class="mt-1 text-[17] text-theme-on-surface">{{ $kpi['value'] }}</text>
                        <text font="semibold" class="text-[11] text-theme-{{ $kpi['tone'] }}">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        <column ref="item-history" class="{{ $card }} p-4">
            <row class="w-full items-end justify-between">
                <text font="semibold" class="text-base text-theme-on-surface">Historique du stock</text>
                <text class="text-xs text-theme-on-surface-variant">{{ $this->periodRangeLabel() }}</text>
            </row>
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-3">
                <row class="gap-[6]">
                    @foreach (ItemDetail::PERIODS as $key => $label)
                        @php $isActive = $key === $period; @endphp
                        <pressable ref="item-period-{{ $key }}" class="h-[32] px-3 items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setPeriod('{{ $key }}')">
                            <text font="semibold" class="text-xs {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $label }}</text>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>
            @if ($this->bars() !== [])
                <row ref="item-history-bars" class="w-full h-[110] mt-4 items-end gap-[3]" a11y-label="Historique du stock sur la période">
                    @foreach ($this->bars() as $bar)
                        <column class="flex-1 h-[{{ $bar['height'] }}] rounded-[3] {{ $bar['low'] ? 'bg-theme-destructive' : 'bg-theme-chart' }}" />
                    @endforeach
                </row>
                <column class="w-full h-[1] bg-theme-outline" />
                <row class="w-full mt-[14] gap-[6]">
                    @foreach ($this->historyStats() as $stat)
                        <column class="flex-1">
                            <text class="text-[10] text-theme-on-surface-variant" :max-lines="1">{{ $stat['label'] }}</text>
                            <text font="bold" class="mt-[2] text-sm text-theme-{{ $stat['tone'] }}">{{ $stat['value'] }}</text>
                        </column>
                    @endforeach
                </row>
                @if ($this->movementStats() !== [])
                    <row ref="item-movements" class="w-full mt-3 gap-2">
                        @foreach ($this->movementStats() as $movement)
                            <column ref="item-movement-{{ $movement['key'] }}" class="flex-1 rounded-2xl bg-theme-surface-variant px-3 py-[10]">
                                <text class="text-[10] text-theme-on-surface-variant" :max-lines="1">{{ $movement['label'] }}</text>
                                <text font="display" class="mt-[2] text-lg text-theme-{{ $movement['tone'] }}">{{ $movement['value'] }}</text>
                            </column>
                        @endforeach
                    </row>
                @endif
                @if ($this->receptions() !== [])
                    <column ref="item-receptions" class="w-full mt-3 gap-[6]">
                        <text font="semibold" class="text-xs uppercase tracking-wide text-theme-on-surface-variant">Réceptions fournisseur</text>
                        @foreach ($this->receptions() as $reception)
                            <pressable ref="item-reception-{{ $reception['public_id'] }}" class="w-full" @press="openReception('{{ $reception['public_id'] }}')" a11y-label="Commande {{ $reception['reference'] }}, reçue le {{ $reception['label'] }}">
                                <row class="w-full items-center gap-2 py-[6]">
                                    <native:icon :ios="Ios::TruckBox" :android="AndroidOutlined::LocalShipping" :size="16" class="text-theme-chart" />
                                    <text font="semibold" class="flex-1 text-[13] text-theme-on-surface">{{ $reception['reference'] }}</text>
                                    <text class="text-xs text-theme-on-surface-variant">reçue le {{ $reception['label'] }}</text>
                                    <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="12" class="text-theme-on-surface-variant" />
                                </row>
                            </pressable>
                        @endforeach
                    </column>
                @endif
            @else
                <text ref="item-history-empty" class="mt-4 text-sm text-theme-on-surface-variant">Aucun historique de stock sur cette période.</text>
            @endif
        </column>

        @if (! $isProduct)
            <text ref="item-variant-settings-note" class="text-xs text-theme-on-surface-variant">Le seuil, le délai et les conditions de commande se règlent sur le produit, pas sur la déclinaison.</text>
        @elseif ($this->canEdit())
            <column ref="item-settings" class="{{ $card }} p-4">
                <text font="semibold" class="text-base text-theme-on-surface">Réglages</text>
                <column class="w-full mt-3 gap-[14]">
                    <column class="w-full gap-[6]">
                        <text font="medium" class="text-sm text-theme-ink-muted">Seuil d'alerte</text>
                        <row class="w-full gap-2">
                            <native:bare-text-input ref="item-threshold-input" native:model="thresholdInput" keyboard="number" a11y-label="Seuil d'alerte" class="{{ $field }}" />
                            @if ($thresholdSaved)
                                <row ref="item-threshold-saved" class="h-[44] px-[14] items-center gap-[6] rounded-[10] bg-theme-success-soft">
                                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="16" class="text-theme-success-fg" />
                                    <text font="semibold" class="text-sm text-theme-success-fg">Enregistré</text>
                                </row>
                            @else
                                <pressable ref="item-threshold-save" class="h-[44] px-4 items-center justify-center rounded-[10] border border-theme-outline bg-theme-surface" @press="saveThreshold">
                                    <text font="semibold" class="text-sm text-theme-on-surface">Enregistrer</text>
                                </pressable>
                            @endif
                        </row>
                    </column>
                    <column class="w-full gap-[6]">
                        <text font="medium" class="text-sm text-theme-ink-muted">Délai fournisseur (jours)</text>
                        <row class="w-full gap-2">
                            <native:bare-text-input ref="item-lead-time-input" native:model="leadTimeInput" keyboard="number" a11y-label="Délai fournisseur (jours)" class="{{ $field }}" />
                            @if ($leadTimeSaved)
                                <row ref="item-lead-time-saved" class="h-[44] px-[14] items-center gap-[6] rounded-[10] bg-theme-success-soft">
                                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="16" class="text-theme-success-fg" />
                                    <text font="semibold" class="text-sm text-theme-success-fg">Enregistré</text>
                                </row>
                            @else
                                <pressable ref="item-lead-time-save" class="h-[44] px-4 items-center justify-center rounded-[10] border border-theme-outline bg-theme-surface" @press="saveLeadTime">
                                    <text font="semibold" class="text-sm text-theme-on-surface">Enregistrer</text>
                                </pressable>
                            @endif
                        </row>
                        <text ref="item-lead-time-hint" class="text-xs text-theme-on-surface-variant">{{ blank($leadTimeInput) ? 'Vide : suit le délai du fournisseur ('.(int) ($item['supplier_lead_time_days'] ?? 15).' j).' : 'Utilisé pour les prévisions de stock. Videz le champ pour suivre le fournisseur.' }}</text>
                    </column>
                    <column class="w-full gap-[6]">
                        <text font="medium" class="text-sm text-theme-ink-muted">Conditions de commande</text>
                        <row class="w-full gap-2">
                            <native:bare-text-input ref="item-min-order-input" native:model="minOrderQuantityInput" keyboard="number" placeholder="Qté minimum" a11y-label="Quantité minimum de commande" class="{{ $field }}" />
                            <native:bare-text-input ref="item-pack-size-input" native:model="packSizeInput" keyboard="number" placeholder="Colisage" a11y-label="Colisage" class="{{ $field }}" />
                        </row>
                        @if ($orderTermsSaved)
                            <row ref="item-order-terms-saved" class="h-[44] px-[14] items-center gap-[6] rounded-[10] bg-theme-success-soft">
                                <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="16" class="text-theme-success-fg" />
                                <text font="semibold" class="text-sm text-theme-success-fg">Enregistré</text>
                            </row>
                        @else
                            <pressable ref="item-order-terms-save" class="h-[44] px-4 items-center justify-center rounded-[10] border border-theme-outline bg-theme-surface" @press="saveOrderTerms">
                                <text font="semibold" class="text-sm text-theme-on-surface">Enregistrer</text>
                            </pressable>
                        @endif
                        <text class="text-xs text-theme-on-surface-variant">La quantité suggérée au réassort est arrondie à ces conditions.</text>
                    </column>
                </column>
            </column>
        @endif
    </column>
</refreshable>

<native:bottom-bar>
    <column class="w-full px-5 pt-[14] pb-2">
        <pressable ref="item-new-supplier-order" class="w-full h-[54] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="newSupplierOrder">
            <row class="items-center gap-2">
                <native:icon :ios="Ios::TruckBox" :android="AndroidOutlined::LocalShipping" :size="20" class="text-theme-on-primary" />
                <text font="semibold" class="text-base text-theme-on-primary">Nouvelle commande fournisseur</text>
            </row>
        </pressable>
    </column>
</native:bottom-bar>
