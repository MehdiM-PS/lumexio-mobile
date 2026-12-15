@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\ItemDetail')
@php
    $status = $this->status();
    $daysLeft = $this->daysLeft();
    $isProduct = ($item['type'] ?? null) === 'product';
    $card = 'w-full rounded-[22] bg-theme-surface';
    // Settings-style rows: label leading, the value field trailing.
    $settingRow = 'w-full items-center gap-3 px-4 py-[9]';
    $field = 'w-[88] h-[34] px-3 rounded-[10] bg-theme-surface-variant text-right text-[16] text-theme-on-surface';
    $subtitle = collect([$item['category_name'] ?? null, $item['supplier_name'] ?? null])->filter()->implode(' · ');
@endphp
{{-- Pushed into a fresh native_root_stack, hence the explicit `back`
(see supplier-form.blade.php). --}}
<top-bar title="{{ $item['name'] ?? 'Détail' }}" back />

<refreshable fill @refresh="loadHistory">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @if ($lastApiError)
            <row ref="item-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full items-center gap-[14]">
            <column class="h-[80] w-[80] items-center justify-center rounded-[20] bg-theme-surface" a11y-label="Photo du produit">
                <native:icon :ios="Ios::PhotoArtframe" :android="AndroidOutlined::Image" :size="26" class="text-theme-on-surface-variant" />
            </column>
            <column class="flex-1">
                <row class="w-full items-center gap-[6]">
                    @if ($this->tracksStock())
                        <row ref="item-status" class="items-center gap-[5] rounded-full bg-theme-{{ $status['soft'] }} px-2 py-[3]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $status['dot'] }}" />
                            <text font="semibold" class="text-[12] text-theme-{{ $status['fg'] }}">{{ $status['label'] }}</text>
                        </row>
                    @else
                        <row ref="item-untracked" class="items-center rounded-full bg-theme-surface px-2 py-[3]">
                            <text font="semibold" class="text-[12] text-theme-ink-muted">Stock non suivi</text>
                        </row>
                    @endif
                    @if (filled($item['reference'] ?? null))
                        <text class="font-mono text-[13] text-theme-on-surface-variant">{{ $item['reference'] }}</text>
                    @endif
                </row>
                <text ref="item-name" font="display" class="mt-[6] text-[24] leading-[28px] tracking-tight text-theme-on-background">{{ $item['name'] ?? '' }}</text>
                @if ($subtitle !== '')
                    <text class="mt-1 text-[15] text-theme-on-surface-variant">{{ $subtitle }}</text>
                @endif
            </column>
        </row>

        @if (! $this->tracksStock())
            <row ref="item-untracked-note" class="w-full items-start gap-3 rounded-[22] bg-theme-surface p-4">
                <native:icon :ios="Ios::InfoCircleFill" :android="AndroidOutlined::Info" :size="17" class="text-theme-on-surface-variant" />
                <text class="flex-1 text-[15] leading-[20px] text-theme-ink-muted">La boutique ne suit pas le stock de ce produit : pas de prévision de rupture ni d'alerte de stock.</text>
            </row>
        @else
        <column ref="item-days-left" class="w-full rounded-[22] bg-theme-{{ $status['soft'] }} p-4">
            <row class="w-full items-center justify-between">
                <text font="semibold" class="text-[13] text-theme-{{ $status['fg'] }}">Jours restants</text>
                <text font="semibold" class="text-[13] text-theme-{{ $status['fg'] }}">{{ $daysLeft['orderBy'] }}</text>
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
                <text class="text-[13] text-theme-{{ $status['fg'] }}">{{ $daysLeft['stockout'] }}</text>
                <text ref="item-lead-time" class="text-[13] text-theme-{{ $status['fg'] }}">{{ $daysLeft['leadTime'] }}</text>
            </row>
        </column>
        @endif

        @foreach (array_chunk($this->kpis(), 3) as $kpiRow)
            <row class="w-full gap-2">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-[18] bg-theme-surface px-3 py-[10]">
                        <text class="h-[30] text-[12] leading-[15px] text-theme-on-surface-variant" :max-lines="2">{{ $kpi['label'] }}</text>
                        <text font="display" class="mt-1 text-[19] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpi['value'] }}</text>
                        <text font="semibold" class="text-[12] text-theme-{{ $kpi['tone'] }}">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @include('native.partials.section-header', ['title' => 'Historique du stock', 'note' => $this->periodRangeLabel()])
        <column ref="item-history" class="{{ $card }} p-4">
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
                <row class="gap-[6]">
                    @foreach (ItemDetail::PERIODS as $key => $label)
                        @php $isActive = $key === $period; @endphp
                        <pressable ref="item-period-{{ $key }}" class="h-[32] px-3 items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface-variant' }}" @press="setPeriod('{{ $key }}')" a11y-label="{{ $label }}{{ $isActive ? ', sélectionné' : '' }}">
                            <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $label }}</text>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>
            @include('native.partials.loading-bar', ['busy' => $loadingHistory, 'ref' => 'item-history-loading', 'class' => 'mt-3'])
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
                            <text class="text-[12] text-theme-on-surface-variant" :max-lines="1">{{ $stat['label'] }}</text>
                            <text font="semibold" class="mt-[2] text-[15] text-theme-{{ $stat['tone'] }}">{{ $stat['value'] }}</text>
                        </column>
                    @endforeach
                </row>
                @if ($this->movementStats() !== [])
                    <row ref="item-movements" class="w-full mt-3 gap-2">
                        @foreach ($this->movementStats() as $movement)
                            <column ref="item-movement-{{ $movement['key'] }}" class="flex-1 rounded-[14] bg-theme-surface-variant px-3 py-[10]">
                                <text class="text-[12] text-theme-on-surface-variant" :max-lines="1">{{ $movement['label'] }}</text>
                                <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-{{ $movement['tone'] }}">{{ $movement['value'] }}</text>
                            </column>
                        @endforeach
                    </row>
                @endif
                @if ($this->receptions() !== [])
                    <column ref="item-receptions" class="w-full mt-4">
                        <text font="semibold" class="text-[13] text-theme-on-surface-variant">Réceptions fournisseur</text>
                        @foreach ($this->receptions() as $reception)
                            <column class="h-[1] mt-[6] bg-theme-outline" />
                            <pressable ref="item-reception-{{ $reception['public_id'] }}" class="w-full" @press="openReception('{{ $reception['public_id'] }}')" a11y-label="Commande {{ $reception['reference'] }}, reçue le {{ $reception['label'] }}">
                                <row class="w-full items-center gap-[10] pt-[6] pb-[2]">
                                    <native:icon :ios="Ios::ShippingboxFill" :android="AndroidOutlined::LocalShipping" :size="16" class="text-theme-chart" />
                                    <text class="flex-1 font-mono text-[15] text-theme-on-surface">{{ $reception['reference'] }}</text>
                                    <text class="text-[13] text-theme-on-surface-variant">reçue le {{ $reception['label'] }}</text>
                                    <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                                </row>
                            </pressable>
                        @endforeach
                    </column>
                @endif
            @else
                <text ref="item-history-empty" class="mt-4 text-[15] text-theme-on-surface-variant">Aucun historique de stock sur cette période.</text>
            @endif
        </column>

        @if (! $isProduct)
            <text ref="item-variant-settings-note" class="px-4 text-[13] leading-[18px] text-theme-on-surface-variant">Le seuil, le délai et les conditions de commande se règlent sur le produit, pas sur la déclinaison.</text>
        @elseif ($this->canEdit())
            @include('native.partials.section-header', ['title' => 'Réglages'])
            <column ref="item-settings" class="{{ $card }}">
                <row class="{{ $settingRow }}">
                    <text class="flex-1 text-[16] text-theme-on-surface">Seuil d'alerte</text>
                    <native:bare-text-input ref="item-threshold-input" native:model="thresholdInput" keyboard="number" a11y-label="Seuil d'alerte" class="{{ $field }}" />
                    <column class="w-[44] items-center">
                        @if ($thresholdSaved)
                            <native:icon ref="item-threshold-saved" :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="22" a11y-label="Enregistré" class="text-theme-success" />
                        @else
                            <pressable ref="item-threshold-save" class="h-[34] px-3 items-center justify-center rounded-full bg-theme-primary" @press="saveThreshold" a11y-label="Enregistrer">
                                @if ($savingThreshold)
                                    <activity-indicator size="small" :color="theme('on-primary')" />
                                @else
                                    <text font="semibold" class="text-[14] text-theme-on-primary">OK</text>
                                @endif
                            </pressable>
                        @endif
                    </column>
                </row>
                <column class="h-[1] ml-4 bg-theme-outline" />
                <row class="{{ $settingRow }}">
                    <text class="flex-1 text-[16] text-theme-on-surface">Délai fournisseur (j)</text>
                    <native:bare-text-input ref="item-lead-time-input" native:model="leadTimeInput" keyboard="number" a11y-label="Délai fournisseur (jours)" class="{{ $field }}" />
                    <column class="w-[44] items-center">
                        @if ($leadTimeSaved)
                            <native:icon ref="item-lead-time-saved" :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="22" a11y-label="Enregistré" class="text-theme-success" />
                        @else
                            <pressable ref="item-lead-time-save" class="h-[34] px-3 items-center justify-center rounded-full bg-theme-primary" @press="saveLeadTime" a11y-label="Enregistrer">
                                @if ($savingLeadTime)
                                    <activity-indicator size="small" :color="theme('on-primary')" />
                                @else
                                    <text font="semibold" class="text-[14] text-theme-on-primary">OK</text>
                                @endif
                            </pressable>
                        @endif
                    </column>
                </row>
            </column>
            <text ref="item-lead-time-hint" class="px-4 text-[13] leading-[18px] text-theme-on-surface-variant">{{ blank($leadTimeInput) ? 'Vide : suit le délai du fournisseur ('.(int) ($item['supplier_lead_time_days'] ?? 15).' j).' : 'Utilisé pour les prévisions de stock. Videz le champ pour suivre le fournisseur.' }}</text>

            <text class="px-4 pt-2 text-[13] text-theme-on-surface-variant">Conditions de commande</text>
            <column class="{{ $card }}">
                <row class="{{ $settingRow }}">
                    <text class="flex-1 text-[16] text-theme-on-surface">Quantité minimum</text>
                    <native:bare-text-input ref="item-min-order-input" native:model="minOrderQuantityInput" keyboard="number" placeholder="—" a11y-label="Quantité minimum de commande" class="{{ $field }}" />
                    <column class="w-[44]" />
                </row>
                <column class="h-[1] ml-4 bg-theme-outline" />
                <row class="{{ $settingRow }}">
                    <text class="flex-1 text-[16] text-theme-on-surface">Colisage</text>
                    <native:bare-text-input ref="item-pack-size-input" native:model="packSizeInput" keyboard="number" placeholder="—" a11y-label="Colisage" class="{{ $field }}" />
                    <column class="w-[44] items-center">
                        @if ($orderTermsSaved)
                            <native:icon ref="item-order-terms-saved" :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="22" a11y-label="Enregistré" class="text-theme-success" />
                        @else
                            <pressable ref="item-order-terms-save" class="h-[34] px-3 items-center justify-center rounded-full bg-theme-primary" @press="saveOrderTerms" a11y-label="Enregistrer">
                                @if ($savingOrderTerms)
                                    <activity-indicator size="small" :color="theme('on-primary')" />
                                @else
                                    <text font="semibold" class="text-[14] text-theme-on-primary">OK</text>
                                @endif
                            </pressable>
                        @endif
                    </column>
                </row>
            </column>
            <text class="px-4 text-[13] leading-[18px] text-theme-on-surface-variant">La quantité suggérée au réassort est arrondie à ces conditions.</text>
        @endif
    </column>
</refreshable>

<native:bottom-bar class="glass">
    <column class="w-full px-4 pt-3 pb-2">
        <pressable ref="item-new-supplier-order" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="newSupplierOrder">
            <row class="items-center gap-2">
                <native:icon :ios="Ios::ShippingboxFill" :android="AndroidOutlined::LocalShipping" :size="17" class="text-theme-on-primary" />
                <text font="semibold" class="text-[16] text-theme-on-primary">Nouvelle commande fournisseur</text>
            </row>
        </pressable>
    </column>
</native:bottom-bar>
