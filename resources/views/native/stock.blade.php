@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Stock')
@php
    $counts = $this->statusCounts();
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Stock', 'addAction' => 'newSupplierOrder', 'addLabel' => 'Nouvelle commande fournisseur'])

{{-- A lazy native list: only the rows on screen are built, and a row that
     didn't change isn't drawn again. The sheets stay outside it, since a
     list only creates the rows it shows. --}}
<column class="w-full h-full">
    <native:list ref="stock-list" class="w-full flex-1" transparent on-refresh="refresh">
        <column class="w-full px-4 pt-2 pb-3 gap-3">
            @include('native.partials.stock-sections', ['active' => 'stock'])

            @if ($lastApiError)
                <row ref="stock-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                    <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                    <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
                </row>
            @endif

            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
                <row class="gap-[10]">
                    @foreach (Stock::STATUSES as $key => $status)
                        @php $isActive = $key === $statusFilter; @endphp
                        <pressable ref="stock-status-{{ $key }}" class="w-[116] p-[14] rounded-[20] {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setStatusFilter('{{ $key }}')" a11y-label="{{ $status['label'] }}, {{ $counts[$key] }}{{ $isActive ? ', sélectionné' : '' }}">
                            <row class="items-center gap-[6]">
                                <column class="h-[8] w-[8] rounded-full bg-theme-{{ $status['dot'] }}" />
                                <text font="semibold" class="text-[13] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface-variant' }}" :max-lines="1">{{ $status['label'] }}</text>
                            </row>
                            <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight {{ $isActive ? 'text-theme-surface' : 'text-theme-'.$status['fg'] }}">{{ number_format($counts[$key], 0, ',', ' ') }}</text>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>

            <row class="w-full gap-2">
                <row class="flex-1 h-[44] items-center gap-2 rounded-full bg-theme-surface pl-[14] pr-3">
                    <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="17" class="text-theme-on-surface-variant" />
                    <native:bare-text-input ref="stock-search" native:model.debounce.400ms="search" placeholder="Nom ou référence…" a11y-label="Rechercher" class="flex-1 text-[15]" />
                </row>
                <pressable ref="stock-filters" class="h-[44] w-[44] items-center justify-center rounded-full {{ $this->activeFilterCount() > 0 ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="openFilters" a11y-label="Filtres : catégorie, fournisseur, produits inactifs, {{ $this->activeFilterCount() }} actif(s)">
                    <native:icon :ios="Ios::Line3HorizontalDecrease" :android="AndroidOutlined::FilterList" :size="19" class="{{ $this->activeFilterCount() > 0 ? 'text-theme-surface' : 'text-theme-on-surface' }}" />
                </pressable>
            </row>

            <row class="w-full px-1 items-center justify-between">
                <text class="text-[13] text-theme-on-surface-variant">{{ $this->countLabel() }}</text>
                <row class="items-center gap-[5]">
                    <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="12" class="text-theme-on-surface-variant" />
                    <text class="text-[13] text-theme-on-surface-variant">Prévisions IA</text>
                </row>
            </row>

            @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'stock-loading', 'class' => '-mt-[7] -mb-[8]'])
        </column>

        @forelse ($this->rows() as $row)
            <column native:key="stock-row-{{ $row['type'] }}-{{ $row['id'] }}" class="w-full px-4 pb-[10] {{ $loading ? 'opacity-50' : '' }}">
                <pressable ref="stock-item-{{ $row['type'] }}-{{ $row['id'] }}" class="w-full rounded-[22] bg-theme-surface p-[14]" @press="openItem('{{ $row['type'] }}', {{ $row['id'] }})" a11y-label="{{ $row['name'] }}, {{ $row['badge']['label'] }}, {{ $row['quantity'] }} en stock">
                    <row class="w-full items-start gap-3">
                        <column class="h-[44] w-[44] items-center justify-center rounded-[12] bg-theme-{{ $row['thumb'] }}">
                            <text font="bold" class="text-[13] text-theme-ink-muted">{{ $row['initials'] }}</text>
                        </column>
                        <column class="flex-1 gap-[2]">
                            <row class="w-full items-start gap-[6]">
                                <text font="medium" class="flex-1 text-[16] leading-[21px] text-theme-on-surface">{{ $row['name'] }}</text>
                                @if ($row['type'] === 'variant')
                                    <column class="rounded-full bg-theme-surface-variant px-[7] py-[1]">
                                        <text font="semibold" class="text-[11] text-theme-ink-muted">Variante</text>
                                    </column>
                                @endif
                            </row>
                            <text class="font-mono text-[13] text-theme-on-surface-variant">{{ $row['reference'] }}</text>
                        </column>
                        <row class="items-center gap-[5] rounded-full bg-theme-{{ $row['badge']['soft'] }} px-2 py-[3]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $row['badge']['dot'] }}" />
                            <text font="semibold" class="text-[12] text-theme-{{ $row['badge']['fg'] }}">{{ $row['badge']['label'] }}</text>
                        </row>
                    </row>
                    <row class="w-full mt-3 gap-2">
                        <column class="flex-1 rounded-[14] bg-theme-surface-variant px-[10] py-2">
                            <text class="text-[12] text-theme-on-surface-variant" :max-lines="1">Stock actuel</text>
                            <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-on-surface">{{ $row['quantity'] }}</text>
                            <text font="semibold" class="h-[14] text-[11] text-theme-primary-fg">{{ $row['expected'] }}</text>
                        </column>
                        <column class="flex-1 rounded-[14] bg-theme-surface-variant px-[10] py-2">
                            <text class="text-[12] text-theme-on-surface-variant" :max-lines="1">Jours restants</text>
                            <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-{{ $row['badge']['fg'] }}">{{ $row['days'] }}</text>
                            <row class="w-full h-[4] mt-[5] rounded-full bg-theme-outline">
                                @if ($row['cover'] > 0)
                                    @include('native.partials.bar-fill', ['percent' => $row['cover'], 'class' => 'h-full rounded-full bg-theme-'.($row['badge']['dot'])])
                                @endif
                            </row>
                        </column>
                        <column class="flex-1 rounded-[14] bg-theme-surface-variant px-[10] py-2">
                            <text class="text-[12] text-theme-on-surface-variant" :max-lines="1">Qté recom.</text>
                            <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-on-surface">{{ $row['reorder'] }}</text>
                            <text class="h-[14] text-[11] text-theme-on-surface-variant">dem. 30 j : {{ $row['demand'] }}</text>
                        </column>
                    </row>
                    <row class="w-full mt-[10] items-center justify-between">
                        <row class="items-center gap-[6]">
                            <native:icon :ios="Ios::ClockCircle" :android="AndroidOutlined::Schedule" :size="14" class="text-theme-{{ $row['whenTone'] }}" />
                            <text font="semibold" class="text-[13] text-theme-{{ $row['whenTone'] }}">{{ $row['when'] }}</text>
                        </row>
                        @if ($row['waiters'] > 0)
                            <row class="items-center gap-1">
                                <native:icon :ios="Ios::BellBadge" :android="AndroidOutlined::NotificationsActive" :size="14" class="text-theme-info-fg" />
                                <text font="semibold" class="text-[13] text-theme-info-fg">{{ $row['waiters'] }} en attente</text>
                            </row>
                        @endif
                    </row>
                </pressable>
            </column>
        @empty
            <column class="w-full px-4">
                @if (! $lastApiError && ! $loading)
                    <column ref="stock-empty" class="w-full items-center gap-2 rounded-[22] bg-theme-surface p-8">
                        <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="22" class="text-theme-on-surface-variant" />
                        <text class="text-center text-[15] text-theme-on-surface-variant">Aucun produit ne correspond à ces filtres.</text>
                    </column>
                @endif
            </column>
        @endforelse

        <column class="w-full h-[14]" />
    </native:list>

    <native:bottom-sheet ref="stock-filters-sheet" :visible="$filtersOpen" detents="medium,large" title="Filtres" close-label="Fermer" @dismiss="closeFilters">
        <native:scroll-view class="w-full h-full">
            <column class="w-full px-4 pt-2 pb-8 gap-5">
                @if ($loadingFilters)
                    <row ref="stock-filters-loading" class="w-full justify-center py-4">
                        <activity-indicator size="small" />
                    </row>
                @endif
                @foreach (['Catégorie' => [$categories, 'toggleCategory', $categoryIds], 'Fournisseur' => [$suppliers, 'toggleSupplier', $supplierIds]] as $title => [$options, $method, $selectedIds])
                    @if ($options !== [])
                        <column class="w-full gap-2">
                            <text font="semibold" class="px-1 text-[13] text-theme-on-surface-variant">{{ $title }}</text>
                            <row class="w-full flex-wrap gap-2">
                                @foreach ($options as $option)
                                    @php $isSelected = in_array($option['id'], $selectedIds, true); @endphp
                                    <pressable class="h-[34] px-[14] items-center justify-center rounded-full {{ $isSelected ? 'bg-theme-on-surface' : 'bg-theme-surface-variant' }}" @press="{{ $method }}({{ $option['id'] }})" a11y-label="{{ $option['name'] }}{{ $isSelected ? ', sélectionné' : '' }}">
                                        <text font="{{ $isSelected ? 'semibold' : 'medium' }}" class="text-[14] {{ $isSelected ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $option['name'] }}</text>
                                    </pressable>
                                @endforeach
                            </row>
                        </column>
                    @endif
                @endforeach
                <row class="w-full items-center gap-3 rounded-[22] bg-theme-surface-variant px-4 py-[10]">
                    <text class="flex-1 text-[16] text-theme-on-surface">Inclure les produits inactifs</text>
                    <native:toggle ref="stock-filters-inactive" :value="$includeInactive" @change="toggleInactive" a11y-label="Inclure les produits inactifs" />
                </row>
                <column class="w-full gap-2">
                    <pressable ref="stock-filters-apply" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="closeFilters">
                        <text font="semibold" class="text-[16] text-theme-on-primary">Appliquer</text>
                    </pressable>
                    <pressable ref="stock-filters-reset" class="w-full h-[44] items-center justify-center" @press="resetFilters">
                        <text font="semibold" class="text-[16] text-theme-primary-fg">Réinitialiser</text>
                    </pressable>
                </column>
            </column>
        </native:scroll-view>
    </native:bottom-sheet>

    @include('native.partials.shop-switcher-sheet')
    @include('native.partials.account-sheet', [
        'accountInitials' => $this->accountInitials(),
        'accountName' => $this->accountName(),
        'accountEmail' => $this->accountEmail(),
    ])
</column>
