@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\Support\SupplierOrderPresenter')
@php
    $tile = 'flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3';
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-[96] gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Stock</text>

        @include('native.partials.stock-sections', ['active' => 'supplier-orders'])

        @if ($lastApiError)
            <row ref="supplier-orders-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full gap-[10]">
            <row class="w-full gap-[10]">
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">Total commandes</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-on-surface">{{ $stats['total'] ?? 0 }}</text>
                </column>
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">En attente</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-warning-fg">{{ $stats['pending'] ?? 0 }}</text>
                </column>
            </row>
            <row class="w-full gap-[10]">
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">Valeur en cours</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-on-surface">{{ Money::format($stats['pending_value'] ?? 0, 0) }}</text>
                </column>
                <column class="{{ $tile }}">
                    <text class="text-[11] text-theme-on-surface-variant">Reçues ce mois</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-1 text-[22] text-theme-success-fg">{{ $stats['received_month'] ?? 0 }}</text>
                </column>
            </row>
        </column>

        <column class="w-full">
            <row class="w-full gap-2">
                <row class="flex-1 h-[44] items-center gap-[10] rounded-xl border border-theme-outline bg-theme-surface pl-[14] pr-3">
                    <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
                    <native:bare-text-input ref="supplier-orders-search" native:model.debounce.400ms="search" placeholder="Nom, référence ou fournisseur…" a11y-label="Rechercher" class="flex-1 text-[15]" />
                </row>
            </row>
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-[10]">
                <row class="gap-2">
                    <pressable ref="supplier-orders-status-all" class="h-[32] px-3 items-center justify-center rounded-full border {{ $statusFilter === null ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setStatusFilter">
                        <row class="items-center gap-[6]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-line-strong" />
                            <text font="semibold" class="text-xs {{ $statusFilter === null ? 'text-theme-background' : 'text-theme-ink-muted' }}">Tous les statuts</text>
                        </row>
                    </pressable>
                    @foreach (SupplierOrderPresenter::STATUSES as $key => $status)
                        @php $isActive = $statusFilter === $key; @endphp
                        <pressable ref="supplier-orders-status-{{ $key }}" class="h-[32] px-3 items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setStatusFilter('{{ $key }}')">
                            <row class="items-center gap-[6]">
                                <column class="h-[6] w-[6] rounded-full bg-theme-{{ $status['dot'] }}" />
                                <text font="semibold" class="text-xs {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $status['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>
            <pressable ref="supplier-orders-hide-completed" class="w-full mt-[10] px-[2] py-1" @press="toggleHideCompleted" a11y-label="Masquer les terminées" a11y-hint="{{ $hideCompleted ? 'Activé' : 'Désactivé' }}">
                <row class="w-full items-center justify-between">
                    <text font="semibold" class="text-[13] text-theme-ink-muted">Masquer les terminées</text>
                    @include('native.partials.switch', ['on' => $hideCompleted])
                </row>
            </pressable>
        </column>

        <column class="w-full gap-[10]">
            @forelse ($this->cards() as $order)
                <pressable ref="supplier-order-{{ $order['id'] }}" class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14] {{ $order['cancelled'] ? 'opacity-65' : '' }}" @press="openOrder('{{ $order['id'] }}')">
                    <row class="w-full items-start justify-between gap-[10]">
                        <column class="flex-1 gap-[2]">
                            <text font="bold" class="text-[15] text-theme-on-surface" :max-lines="1">{{ $order['name'] }}</text>
                            <row class="items-center gap-1">
                                <text class="font-mono text-xs text-theme-on-surface-variant">{{ $order['reference'] }}</text>
                                <text class="text-xs text-theme-on-surface-variant" :max-lines="1">· {{ $order['supplier'] }}</text>
                            </row>
                        </column>
                        <row class="items-center gap-[5] rounded-md bg-theme-{{ $order['status']['soft'] }} px-2 py-[2]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $order['status']['dot'] }}" />
                            <text font="semibold" class="text-xs text-theme-{{ $order['status']['fg'] }}">{{ $order['status']['label'] }}</text>
                        </row>
                    </row>
                    <row class="w-full mt-3 gap-1">
                        @foreach ($order['segments'] as $segment)
                            <column class="flex-1 h-[4] rounded-full bg-theme-{{ $segment }}" />
                        @endforeach
                    </row>
                    <row class="w-full mt-[10] items-end justify-between">
                        <text class="text-xs text-theme-on-surface-variant">{{ $order['meta'] }}</text>
                        <text font="bold" class="text-[15] text-theme-on-surface">{{ $order['total'] }}</text>
                    </row>
                </pressable>
            @empty
                @if (! $lastApiError)
                    <column ref="supplier-orders-empty" class="w-full items-center rounded-3xl border-theme-line-strong border-[1.5] px-5 py-8">
                        <text class="text-center text-sm text-theme-ink-muted">Aucune commande ne correspond à ces filtres.</text>
                    </column>
                @endif
            @endforelse

            @if ($hasMorePages)
                <pressable ref="supplier-orders-load-more" class="w-full h-[44] items-center justify-center rounded-xl border border-theme-outline bg-theme-surface" @press="loadMore">
                    <text font="semibold" class="text-sm text-theme-ink-muted">Voir plus de commandes</text>
                </pressable>
            @endif
        </column>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
<native:fab ref="supplier-orders-new" icon="plus" label="Nouvelle commande" corner-radius="18" edge-offset="20" bottom-offset="20" @tap="newOrder" a11y-label="Nouvelle commande" />
