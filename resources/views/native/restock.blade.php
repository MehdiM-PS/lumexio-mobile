@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $kpis = $this->kpis();
    $cart = $this->cart();
    $tile = 'flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3';
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Stock</text>

        @include('native.partials.stock-sections', ['active' => 'restock'])

        @if ($lastApiError)
            <row ref="restock-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full">
            <text class="text-[13] text-theme-ink-muted">{{ $kpis['summary'] }}</text>
            <row class="w-full mt-3 gap-[10]">
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">Produits à commander</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-on-surface">{{ $kpis['products'] }}</text>
                </column>
                <column class="flex-1 rounded-[14] bg-theme-danger-soft p-3">
                    <text class="text-[11] text-theme-danger-fg">Urgents (rupture ou dépassés)</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-danger-fg">{{ $kpis['urgent'] }}</text>
                </column>
            </row>
            <row class="w-full mt-[10] gap-[10]">
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">Fournisseurs concernés</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-on-surface">{{ $kpis['suppliers'] }}</text>
                </column>
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">Valeur de commande estimée</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-on-surface">{{ $kpis['value'] }}</text>
                </column>
            </row>
        </column>

        <column class="w-full">
            <row class="w-full h-[44] items-center gap-[10] rounded-xl border border-theme-outline bg-theme-surface pl-[14] pr-3">
                <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
                <native:bare-text-input ref="restock-search" native:model.debounce.400ms="search" placeholder="Rechercher un produit, une référence…" a11y-label="Rechercher" class="flex-1 text-[15]" />
            </row>
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-[10]">
                <row class="gap-2">
                    <pressable ref="restock-supplier-all" class="h-[32] px-3 items-center justify-center rounded-full border {{ $supplierFilter === null ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setSupplierFilter">
                        <text font="semibold" class="text-xs {{ $supplierFilter === null ? 'text-theme-background' : 'text-theme-ink-muted' }}">Tous les fournisseurs</text>
                    </pressable>
                    @foreach ($this->supplierChips() as $chip)
                        @php $isActive = $supplierFilter === $chip['key']; @endphp
                        <pressable ref="restock-supplier-{{ $chip['key'] ?: 'none' }}" class="h-[32] px-3 items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setSupplierFilter('{{ $chip['key'] }}')">
                            <text font="semibold" class="text-xs {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $chip['label'] }}</text>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>
        </column>

        @forelse ($this->groups() as $group)
            <column ref="restock-group-{{ $group['key'] ?: 'none' }}" class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm">
                <row class="w-full items-center gap-[10] rounded-[17] bg-theme-surface-variant px-[14] py-3">
                    <pressable ref="restock-group-toggle-{{ $group['key'] ?: 'none' }}" @press="toggleGroup('{{ $group['key'] }}')" a11y-label="{{ $group['allSelected'] ? 'Désélectionner' : 'Sélectionner' }} tous les produits de {{ $group['name'] }}">
                        @include('native.partials.checkbox', ['on' => $group['allSelected']])
                    </pressable>
                    <column class="flex-1 gap-0">
                        <text font="bold" class="text-sm text-theme-on-surface">{{ $group['name'] }}</text>
                        <text class="text-xs text-theme-on-surface-variant">{{ $group['meta'] }}</text>
                    </column>
                </row>
                @foreach ($group['rows'] as $row)
                    <column class="w-full h-[1] bg-theme-outline" />
                    <row class="w-full items-start gap-[10] px-[14] py-3 {{ $row['selected'] ? 'bg-theme-primary-soft' : '' }}">
                        <pressable ref="restock-toggle-{{ $row['key'] }}" class="mt-[2]" @press="toggle('{{ $row['key'] }}')" a11y-label="Sélectionner {{ $row['name'] }}" a11y-hint="{{ $row['selected'] ? 'Sélectionné' : 'Non sélectionné' }}">
                            @include('native.partials.checkbox', ['on' => $row['selected']])
                        </pressable>
                        <pressable class="flex-1" @press="openItem('{{ $row['type'] }}', {{ $row['id'] }})">
                            <row class="w-full justify-between gap-2">
                                <text font="semibold" class="flex-1 text-sm text-theme-on-surface" :max-lines="1">{{ $row['name'] }}</text>
                                <column class="rounded-md px-[7] py-[1] {{ $row['urgent'] ? 'bg-theme-danger-soft' : 'bg-theme-warning-soft' }}">
                                    <text font="bold" class="text-xs {{ $row['urgent'] ? 'text-theme-danger-fg' : 'text-theme-warning-fg' }}">{{ $row['days'] }}</text>
                                </column>
                            </row>
                            <text class="mt-[2] text-xs text-theme-on-surface-variant">{{ $row['meta'] }}</text>
                            <row class="w-full mt-2 items-center gap-2">
                                <column class="shrink-0 rounded-md bg-theme-primary-soft px-2 py-[3]">
                                    <text font="bold" class="text-xs text-theme-primary-fg" :max-lines="1">{{ $row['quantity'] }} à commander</text>
                                </column>
                                <text class="shrink-0 text-xs text-theme-ink-muted" :max-lines="1">{{ $row['cost'] }} HT</text>
                                <text class="flex-1 text-right text-xs text-theme-on-surface-variant">{{ $row['when'] }}</text>
                            </row>
                        </pressable>
                    </row>
                @endforeach
            </column>
        @empty
            @if (! $lastApiError)
                <column ref="restock-empty" class="w-full items-center rounded-3xl bg-theme-success-soft p-6 gap-2">
                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="20" class="text-theme-success-fg" />
                    <text font="semibold" class="text-center text-sm text-theme-success-fg">Aucun produit à réapprovisionner pour le moment.</text>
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
    <native:bottom-bar>
        <column class="w-full px-4 pb-2">
            <row ref="restock-cart" class="w-full items-center gap-3 rounded-3xl bg-theme-on-surface py-3 pl-4 pr-3 shadow-lg">
                <column class="relative h-[44] w-[44]">
                    <column class="absolute left-0 bottom-0 h-[40] w-[40] items-center justify-center rounded-xl bg-theme-background/12">
                        <native:icon :ios="Ios::CartCircle" :android="AndroidOutlined::ShoppingCart" :size="20" class="text-theme-background" />
                    </column>
                    <column class="absolute top-0 right-0 h-[20] px-[5] items-center justify-center rounded-full bg-theme-primary">
                        <text font="bold" class="text-[11] text-theme-on-primary">{{ $cart['count'] }}</text>
                    </column>
                </column>
                <column class="flex-1 gap-0">
                    <text font="bold" class="text-sm text-theme-background">Panier de réappro</text>
                    <text class="text-xs text-theme-background/75">{{ $cart['count'] > 0 ? $cart['count'].' article(s) sélectionné(s) · '.$cart['value'].' prévus' : 'Sélectionnez des produits pour préparer une commande.' }}</text>
                </column>
                <pressable ref="restock-create" class="h-[40] px-[14] items-center justify-center rounded-full bg-theme-primary {{ $cart['count'] > 0 ? '' : 'opacity-40' }}" @press="createOrders" a11y-label="Créer {{ $cart['orders'] > 1 ? $cart['orders'].' commandes' : 'la commande' }}">
                    <text font="bold" class="text-[13] text-theme-on-primary">Créer {{ $cart['orders'] > 1 ? $cart['orders'].' commandes' : 'la commande' }}</text>
                </pressable>
            </row>
        </column>
    </native:bottom-bar>
@endif
