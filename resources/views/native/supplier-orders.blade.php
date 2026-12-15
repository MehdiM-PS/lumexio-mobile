@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\Support\SupplierOrderPresenter')
@php
    $tile = 'flex-1 rounded-[20] bg-theme-surface p-[14]';
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Stock', 'addAction' => 'newOrder', 'addLabel' => 'Nouvelle commande fournisseur'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.stock-sections', ['active' => 'supplier-orders'])

        @if ($lastApiError)
            <row ref="supplier-orders-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full gap-3">
            <row class="w-full gap-3">
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">Total commandes</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface">{{ $stats['total'] ?? 0 }}</text>
                </column>
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">En attente</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-warning-fg">{{ $stats['pending'] ?? 0 }}</text>
                </column>
            </row>
            <row class="w-full gap-3">
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">Valeur en cours</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface">{{ Money::format($stats['pending_value'] ?? 0, 0) }}</text>
                </column>
                <column class="{{ $tile }}">
                    <text font="semibold" class="text-[13] text-theme-on-surface-variant">Reçues ce mois</text>
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-success-fg">{{ $stats['received_month'] ?? 0 }}</text>
                </column>
            </row>
        </column>

        <column class="w-full">
            <row class="w-full gap-2">
                <row class="flex-1 h-[44] items-center gap-2 rounded-full bg-theme-surface pl-[14] pr-3">
                    <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="17" class="text-theme-on-surface-variant" />
                    <native:bare-text-input ref="supplier-orders-search" native:model.debounce.400ms="search" placeholder="Nom, référence ou fournisseur…" a11y-label="Rechercher" class="flex-1 text-[15]" />
                </row>
            </row>
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-3">
                <row class="gap-2">
                    <pressable ref="supplier-orders-status-all" class="h-[34] px-[14] items-center justify-center rounded-full {{ $statusFilter === null ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setStatusFilter">
                        <row class="items-center gap-[6]">
                            <text font="{{ $statusFilter === null ? 'semibold' : 'medium' }}" class="text-[14] {{ $statusFilter === null ? 'text-theme-surface' : 'text-theme-on-surface' }}">Tous les statuts</text>
                        </row>
                    </pressable>
                    @foreach (SupplierOrderPresenter::STATUSES as $key => $status)
                        @php $isActive = $statusFilter === $key; @endphp
                        <pressable ref="supplier-orders-status-{{ $key }}" class="h-[34] px-[14] items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setStatusFilter('{{ $key }}')">
                            <row class="items-center gap-[6]">
                                <column class="h-[7] w-[7] rounded-full bg-theme-{{ $status['dot'] }}" />
                                <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $status['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>
            <row class="w-full mt-3 items-center gap-3 rounded-[22] bg-theme-surface px-4 py-[10]">
                <text class="flex-1 text-[16] text-theme-on-surface">Masquer les terminées</text>
                <native:toggle ref="supplier-orders-hide-completed" :value="$hideCompleted" @change="toggleHideCompleted" a11y-label="Masquer les terminées" />
            </row>
        </column>

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'supplier-orders-loading', 'class' => '-mt-[7] -mb-[8]'])

        <column class="w-full gap-3 {{ $loading ? 'opacity-50' : '' }}">
            @forelse ($this->cards() as $order)
                <pressable ref="supplier-order-{{ $order['id'] }}" class="w-full rounded-[22] bg-theme-surface p-4 {{ $order['cancelled'] ? 'opacity-65' : '' }}" @press="openOrder('{{ $order['id'] }}')" a11y-label="{{ $order['name'] }}, {{ $order['status']['label'] }}, {{ $order['total'] }}">
                    <row class="w-full items-start justify-between gap-[10]">
                        <column class="flex-1 gap-[2]">
                            <text font="medium" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $order['name'] }}</text>
                            <row class="items-center gap-1">
                                <text class="font-mono text-[13] text-theme-on-surface-variant">{{ $order['reference'] }}</text>
                                <text class="text-[13] text-theme-on-surface-variant" :max-lines="1">· {{ $order['supplier'] }}</text>
                            </row>
                        </column>
                        <row class="items-center gap-[5] rounded-full bg-theme-{{ $order['status']['soft'] }} px-2 py-[3]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $order['status']['dot'] }}" />
                            <text font="semibold" class="text-[12] text-theme-{{ $order['status']['fg'] }}">{{ $order['status']['label'] }}</text>
                        </row>
                    </row>
                    <row class="w-full mt-3 gap-1">
                        @foreach ($order['segments'] as $segment)
                            <column class="flex-1 h-[4] rounded-full bg-theme-{{ $segment }}" />
                        @endforeach
                    </row>
                    <row class="w-full mt-[10] items-end justify-between">
                        <text class="text-[13] text-theme-on-surface-variant">{{ $order['meta'] }}</text>
                        <text font="display" class="text-[17] tracking-tight text-theme-on-surface">{{ $order['total'] }}</text>
                    </row>
                </pressable>
            @empty
                @if (! $lastApiError)
                    <column ref="supplier-orders-empty" class="w-full items-center rounded-[22] bg-theme-surface px-5 py-8">
                        <text class="text-center text-[15] text-theme-on-surface-variant">Aucune commande ne correspond à ces filtres.</text>
                    </column>
                @endif
            @endforelse

            @if ($hasMorePages)
                <pressable ref="supplier-orders-load-more" class="w-full h-[44] items-center justify-center rounded-full bg-theme-surface" @press="loadMore">
                    @if ($loadingMore)
                        <activity-indicator size="small" />
                    @else
                        <text font="semibold" class="text-[15] text-theme-primary-fg">Voir plus de commandes</text>
                    @endif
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
