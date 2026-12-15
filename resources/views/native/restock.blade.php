@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $kpis = $this->kpis();
    $cart = $this->cart();
    $tile = 'flex-1 rounded-[20] bg-theme-surface p-[14]';
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Stock'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.stock-sections', ['active' => 'restock'])

        @if ($lastApiError)
            <row ref="restock-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full">
            <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">{{ $kpis['summary'] }}</text>
            <row class="w-full mt-3 gap-3">
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">Produits à commander</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpis['products'] }}</text>
                </column>
                <column class="flex-1 rounded-[20] bg-[#FF6B4A] p-[14]">
                    <text font="semibold" class="text-[13] text-[#17170F]">Urgents (rupture ou dépassés)</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-[#17170F]">{{ $kpis['urgent'] }}</text>
                </column>
            </row>
            <row class="w-full mt-3 gap-3">
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">Fournisseurs concernés</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpis['suppliers'] }}</text>
                </column>
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">Valeur de commande estimée</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpis['value'] }}</text>
                </column>
            </row>
        </column>

        <column class="w-full">
            <row class="w-full h-[44] items-center gap-2 rounded-full bg-theme-surface pl-[14] pr-3">
                <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="17" class="text-theme-on-surface-variant" />
                <native:bare-text-input ref="restock-search" native:model.debounce.400ms="search" placeholder="Rechercher un produit, une référence…" a11y-label="Rechercher" class="flex-1 text-[15]" />
            </row>
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-3">
                <row class="gap-2">
                    <pressable ref="restock-supplier-all" class="h-[34] px-[14] items-center justify-center rounded-full {{ $supplierFilter === null ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setSupplierFilter">
                        <text font="{{ $supplierFilter === null ? 'semibold' : 'medium' }}" class="text-[14] {{ $supplierFilter === null ? 'text-theme-surface' : 'text-theme-on-surface' }}">Tous les fournisseurs</text>
                    </pressable>
                    @foreach ($this->supplierChips() as $chip)
                        @php $isActive = $supplierFilter === $chip['key']; @endphp
                        <pressable ref="restock-supplier-{{ $chip['key'] ?: 'none' }}" class="h-[34] px-[14] items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setSupplierFilter('{{ $chip['key'] }}')">
                            <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $chip['label'] }}</text>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>
        </column>

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'restock-loading', 'class' => '-mt-[7] -mb-[8]'])

        @forelse ($this->groups() as $group)
            <column ref="restock-group-{{ $group['key'] ?: 'none' }}" class="w-full rounded-[22] bg-theme-surface">
                <row class="w-full items-center gap-3 px-4 py-3">
                    <pressable ref="restock-group-toggle-{{ $group['key'] ?: 'none' }}" @press="toggleGroup('{{ $group['key'] }}')" a11y-label="{{ $group['allSelected'] ? 'Désélectionner' : 'Sélectionner' }} tous les produits de {{ $group['name'] }}">
                        @include('native.partials.checkbox', ['on' => $group['allSelected']])
                    </pressable>
                    <column class="flex-1 gap-0">
                        <text font="display" class="text-[17] tracking-tight text-theme-on-surface">{{ $group['name'] }}</text>
                        <text class="text-[13] text-theme-on-surface-variant">{{ $group['meta'] }}</text>
                    </column>
                </row>
                @foreach ($group['rows'] as $row)
                    <column class="h-[1] ml-[52] bg-theme-outline" />
                    <row class="w-full items-start gap-3 px-4 py-3">
                        <pressable ref="restock-toggle-{{ $row['key'] }}" class="mt-[2]" @press="toggle('{{ $row['key'] }}')" a11y-label="Sélectionner {{ $row['name'] }}" a11y-hint="{{ $row['selected'] ? 'Sélectionné' : 'Non sélectionné' }}">
                            @include('native.partials.checkbox', ['on' => $row['selected']])
                        </pressable>
                        <pressable class="flex-1" @press="openItem('{{ $row['type'] }}', {{ $row['id'] }})" a11y-label="{{ $row['name'] }}, {{ $row['quantity'] }} à commander">
                            <row class="w-full justify-between gap-2">
                                <text font="medium" class="flex-1 text-[16] text-theme-on-surface" :max-lines="1">{{ $row['name'] }}</text>
                                <column class="rounded-full px-[7] py-[2] {{ $row['urgent'] ? 'bg-theme-danger-soft' : 'bg-theme-warning-soft' }}">
                                    <text font="semibold" class="text-[12] {{ $row['urgent'] ? 'text-theme-danger-fg' : 'text-theme-warning-fg' }}">{{ $row['days'] }}</text>
                                </column>
                            </row>
                            <text class="mt-[2] text-[13] text-theme-on-surface-variant">{{ $row['meta'] }}</text>
                            <row class="w-full mt-2 items-center gap-2">
                                <column class="shrink-0 rounded-full bg-theme-surface-variant px-2 py-[3]">
                                    <text font="semibold" class="text-[13] text-theme-on-surface" :max-lines="1">{{ $row['quantity'] }} à commander</text>
                                </column>
                                <text class="shrink-0 text-[13] text-theme-ink-muted" :max-lines="1">{{ $row['cost'] }} HT</text>
                                <text class="flex-1 text-right text-[13] text-theme-on-surface-variant">{{ $row['when'] }}</text>
                            </row>
                        </pressable>
                    </row>
                @endforeach
            </column>
        @empty
            @if (! $lastApiError)
                <column ref="restock-empty" class="w-full items-center rounded-[22] bg-theme-surface p-8 gap-2">
                    <native:icon :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="28" class="text-theme-success" />
                    <text class="text-center text-[15] text-theme-on-surface-variant">Aucun produit à réapprovisionner pour le moment.</text>
                </column>
            @endif
        @endforelse

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>

@if ($suggestions !== [])
    {{-- Pinned above the tab bar like Photos' selection toolbar: the count on the
    leading edge, the action trailing, on the system glass. --}}
    <native:bottom-bar class="glass">
        <row ref="restock-cart" class="w-full items-center gap-3 px-4 py-[10]">
            <column class="flex-1 gap-0">
                <text font="semibold" class="text-[15] text-theme-on-background">{{ $cart['count'] > 0 ? $cart['count'].' article(s) sélectionné(s)' : 'Panier de réappro' }}</text>
                <text class="text-[13] text-theme-on-surface-variant">{{ $cart['count'] > 0 ? $cart['value'].' prévus' : 'Sélectionnez des produits à commander.' }}</text>
            </column>
            <pressable ref="restock-create" class="h-[44] px-4 items-center justify-center rounded-full bg-theme-primary {{ $cart['count'] > 0 ? '' : 'opacity-40' }}" @press="createOrders" a11y-label="Créer {{ $cart['orders'] > 1 ? $cart['orders'].' commandes' : 'la commande' }}">
                @if ($creatingOrders)
                    <activity-indicator size="small" :color="theme('on-primary')" />
                @else
                    <text font="semibold" class="text-[15] text-theme-on-primary">Créer {{ $cart['orders'] > 1 ? $cart['orders'].' commandes' : 'la commande' }}</text>
                @endif
            </pressable>
        </row>
    </native:bottom-bar>
@endif
