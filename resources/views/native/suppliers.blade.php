@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@include('native.partials.tab-nav-bar', ['title' => 'Stock', 'addAction' => 'goToCreate', 'addLabel' => 'Ajouter un fournisseur'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.stock-sections', ['active' => 'suppliers'])

        @if ($lastApiError)
            <row ref="suppliers-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full h-[44] items-center gap-2 rounded-full bg-theme-surface pl-[14] pr-3">
            <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="17" class="text-theme-on-surface-variant" />
            <native:bare-text-input ref="suppliers-search" native:model.debounce.400ms="search" placeholder="Nom, contact ou email…" a11y-label="Rechercher un fournisseur" class="flex-1 text-[15]" />
        </row>

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'suppliers-loading', 'class' => '-mt-[7] -mb-[8]'])

        <column class="w-full rounded-[22] bg-theme-surface">
            @forelse ($suppliers as $supplier)
                @unless ($loop->first)
                    <column class="h-[1] ml-[70] bg-theme-outline" />
                @endunless
                <pressable ref="supplier-{{ $supplier['id'] }}" class="w-full px-4 py-[11]" @press="select({{ $supplier['id'] }})" a11y-label="{{ $supplier['name'] }}">
                    <row class="w-full items-center gap-3">
                        <column class="h-[42] w-[42] items-center justify-center rounded-full bg-theme-primary-soft">
                            <text font="bold" class="text-[14] text-theme-primary-fg">{{ $this->initials($supplier['name']) }}</text>
                        </column>
                        <column class="flex-1 gap-[2]">
                            <text ref="supplier-{{ $supplier['id'] }}-name" font="medium" class="text-[16] text-theme-on-surface">{{ $supplier['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant" :max-lines="1">{{ collect([$supplier['contact_name'] ?? null, $supplier['email'] ?? null, $supplier['phone'] ?? null])->filter()->implode(' · ') ?: 'Aucun contact renseigné' }}</text>
                        </column>
                        @if (($supplier['active_orders_count'] ?? 0) > 0)
                            <column class="rounded-full bg-theme-info-soft px-2 py-[3]">
                                <text font="semibold" class="text-[12] text-theme-info-fg">{{ $supplier['active_orders_count'] }} en cours</text>
                            </column>
                        @endif
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                    </row>
                </pressable>
            @empty
                @if (! $lastApiError)
                    <text ref="suppliers-empty" class="p-4 text-[15] text-theme-on-surface-variant">Aucun fournisseur trouvé.</text>
                @endif
            @endforelse
        </column>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
