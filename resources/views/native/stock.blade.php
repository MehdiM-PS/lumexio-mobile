@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Stock')
@php
    $counts = $this->statusCounts();
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <row class="w-full items-end justify-between gap-3">
            <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Stock</text>
            <pressable ref="stock-new-supplier-order" class="h-[40] px-[14] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="newSupplierOrder" a11y-label="Commande fournisseur">
                <row class="items-center gap-[6]">
                    <native:icon :ios="Ios::Plus" :android="AndroidOutlined::Add" :size="16" class="text-theme-on-primary" />
                    <text font="semibold" class="text-[13] text-theme-on-primary">Commande fournisseur</text>
                </row>
            </pressable>
        </row>

        @include('native.partials.stock-sections', ['active' => 'stock'])

        @if ($lastApiError)
            <row ref="stock-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
            <row class="gap-[10] pt-[2] pb-[6]">
                @foreach (Stock::STATUSES as $key => $status)
                    @php $isActive = $key === $statusFilter; @endphp
                    <pressable ref="stock-status-{{ $key }}" class="w-[112] p-3 rounded-[14] bg-theme-surface {{ $isActive ? 'border-theme-primary' : 'border-theme-card-line shadow-sm' }} border-[1.5]" @press="setStatusFilter('{{ $key }}')" a11y-label="{{ $status['label'] }}, {{ $counts[$key] }}">
                        <row class="items-center gap-[6]">
                            <column class="h-[8] w-[8] rounded-full bg-theme-{{ $status['dot'] }}" />
                            <text font="medium" class="text-xs text-theme-ink-muted" :max-lines="1">{{ $status['label'] }}</text>
                        </row>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-2xl text-theme-{{ $status['fg'] }}">{{ number_format($counts[$key], 0, ',', ' ') }}</text>
                    </pressable>
                @endforeach
            </row>
        </scroll-view>

        <row class="w-full gap-2">
            <row class="flex-1 h-[44] items-center gap-[10] rounded-xl border border-theme-outline bg-theme-surface pl-[14] pr-3">
                <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
                <native:bare-text-input ref="stock-search" native:model.debounce.400ms="search" placeholder="Nom ou référence…" a11y-label="Rechercher" class="flex-1 text-[15]" />
            </row>
            <column class="relative h-[44] w-[44]">
                <pressable ref="stock-filters" class="h-[44] w-[44] items-center justify-center rounded-xl border border-theme-outline bg-theme-surface" @press="openFilters" a11y-label="Filtres : catégorie, fournisseur, produits inactifs, {{ $this->activeFilterCount() }} actif(s)">
                    <native:icon :ios="Ios::SliderHorizontal3" :android="AndroidOutlined::Tune" :size="20" class="text-theme-on-surface" />
                </pressable>
                @if ($this->activeFilterCount() > 0)
                    <column class="absolute top-[8] right-[8] h-[8] w-[8] rounded-full bg-theme-primary" />
                @endif
            </column>
        </row>

        <row class="w-full -mt-1 px-[2] items-center justify-between">
            <text class="text-xs text-theme-on-surface-variant">{{ $this->countLabel() }}</text>
            <row class="items-center gap-[6]">
                <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="13" class="text-theme-primary-fg" />
                <text font="semibold" class="text-xs text-theme-primary-fg">Prévisions calculées par IA</text>
            </row>
        </row>

        <column class="w-full gap-[10]">
            @forelse ($this->rows() as $row)
                <pressable ref="stock-item-{{ $row['type'] }}-{{ $row['id'] }}" class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]" @press="openItem('{{ $row['type'] }}', {{ $row['id'] }})">
                    <row class="w-full items-start gap-3">
                        <column class="h-[44] w-[44] items-center justify-center rounded-xl bg-theme-{{ $row['thumb'] }}">
                            <text font="bold" class="text-[13] text-theme-ink-muted">{{ $row['initials'] }}</text>
                        </column>
                        <column class="flex-1 gap-[2]">
                            <row class="items-center gap-[6]">
                                <text font="semibold" class="text-sm text-theme-on-surface" :max-lines="1">{{ $row['name'] }}</text>
                                @if ($row['type'] === 'variant')
                                    <column class="rounded-[5] bg-theme-surface-variant px-[6] py-[1]">
                                        <text font="semibold" class="text-[10] text-theme-ink-muted">Variant</text>
                                    </column>
                                @endif
                            </row>
                            <text class="font-mono text-xs text-theme-on-surface-variant">{{ $row['reference'] }}</text>
                        </column>
                        <row class="items-center gap-[5] rounded-md bg-theme-{{ $row['badge']['soft'] }} px-2 py-[2]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $row['badge']['dot'] }}" />
                            <text font="semibold" class="text-xs text-theme-{{ $row['badge']['fg'] }}">{{ $row['badge']['label'] }}</text>
                        </row>
                    </row>
                    <row class="w-full mt-3 gap-2">
                        <column class="flex-1 rounded-[10] bg-theme-surface-variant px-[10] py-2">
                            <text class="text-[11] text-theme-on-surface-variant">Stock actuel</text>
                            <text font="bold" class="mt-[2] text-[15] text-theme-on-surface">{{ $row['quantity'] }}</text>
                            <text font="semibold" class="h-[14] text-[11] text-theme-primary-fg">{{ $row['expected'] }}</text>
                        </column>
                        <column class="flex-1 rounded-[10] bg-theme-surface-variant px-[10] py-2">
                            <text class="text-[11] text-theme-on-surface-variant">Jours restants</text>
                            <text font="bold" class="mt-[2] text-[15] text-theme-{{ $row['badge']['fg'] }}">{{ $row['days'] }}</text>
                            <row class="w-full h-[4] mt-[5] rounded-full bg-theme-outline">
                                @if ($row['cover'] > 0)
                                    @include('native.partials.bar-fill', ['percent' => $row['cover'], 'class' => 'h-full rounded-full bg-theme-'.($row['badge']['dot'])])
                                @endif
                            </row>
                        </column>
                        <column class="flex-1 rounded-[10] bg-theme-surface-variant px-[10] py-2">
                            <text class="text-[11] text-theme-on-surface-variant">Qté recom.</text>
                            <text font="bold" class="mt-[2] text-[15] text-theme-on-surface">{{ $row['reorder'] }}</text>
                            <text class="h-[14] text-[11] text-theme-on-surface-variant">dem. 30 j : {{ $row['demand'] }}</text>
                        </column>
                    </row>
                    <row class="w-full mt-[10] items-center justify-between">
                        <row class="items-center gap-[6]">
                            <native:icon :ios="Ios::ClockCircle" :android="AndroidOutlined::Schedule" :size="14" class="text-theme-{{ $row['whenTone'] }}" />
                            <text font="semibold" class="text-xs text-theme-{{ $row['whenTone'] }}">{{ $row['when'] }}</text>
                        </row>
                        @if ($row['waiters'] > 0)
                            <row class="items-center gap-1">
                                <native:icon :ios="Ios::BellBadge" :android="AndroidOutlined::NotificationsActive" :size="14" class="text-theme-info-fg" />
                                <text font="semibold" class="text-xs text-theme-info-fg">{{ $row['waiters'] }} en attente</text>
                            </row>
                        @endif
                    </row>
                </pressable>
            @empty
                @if (! $lastApiError)
                    <column ref="stock-empty" class="w-full items-center rounded-3xl border-theme-line-strong border-[1.5] p-8">
                        <text class="text-center text-sm text-theme-ink-muted">Aucun produit ne correspond à ces filtres.</text>
                    </column>
                @endif
            @endforelse
        </column>

        <native:bottom-sheet ref="stock-filters-sheet" :visible="$filtersOpen" detents="medium,large" @dismiss="closeFilters">
            <column class="w-full px-5 pt-[28] pb-[32] gap-4">
                <row class="w-full items-center justify-between">
                    <text font="bold" class="text-[19] text-theme-on-surface">Filtres</text>
                    <pressable ref="stock-filters-reset" class="py-[6]" @press="resetFilters">
                        <text font="semibold" class="text-[13] text-theme-primary-fg">Réinitialiser</text>
                    </pressable>
                </row>
                @foreach (['Catégorie' => [$categories, 'toggleCategory', $categoryIds], 'Fournisseur' => [$suppliers, 'toggleSupplier', $supplierIds]] as $title => [$options, $method, $selectedIds])
                    @if ($options !== [])
                        <column class="w-full gap-2">
                            <text font="semibold" class="text-xs uppercase tracking-wider text-theme-on-surface-variant">{{ $title }}</text>
                            <row class="w-full flex-wrap gap-2">
                                @foreach ($options as $option)
                                    @php $isSelected = in_array($option['id'], $selectedIds, true); @endphp
                                    <pressable class="h-[32] px-3 items-center justify-center rounded-full border {{ $isSelected ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="{{ $method }}({{ $option['id'] }})">
                                        <text font="semibold" class="text-xs {{ $isSelected ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $option['name'] }}</text>
                                    </pressable>
                                @endforeach
                            </row>
                        </column>
                    @endif
                @endforeach
                <pressable ref="stock-filters-inactive" class="w-full py-1" @press="toggleInactive" a11y-label="Inclure les produits inactifs" a11y-hint="{{ $includeInactive ? 'Activé' : 'Désactivé' }}">
                    <row class="w-full items-center justify-between gap-3">
                        <text font="medium" class="flex-1 text-sm text-theme-on-surface">Inclure les produits inactifs</text>
                        @include('native.partials.switch', ['on' => $includeInactive])
                    </row>
                </pressable>
                <pressable ref="stock-filters-apply" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="closeFilters">
                    <text font="semibold" class="text-[15] text-theme-on-primary">Appliquer</text>
                </pressable>
            </column>
        </native:bottom-sheet>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
