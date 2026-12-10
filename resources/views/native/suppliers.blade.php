@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-[96] gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Stock</text>

        @include('native.partials.stock-sections', ['active' => 'suppliers'])

        @if ($lastApiError)
            <row ref="suppliers-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full h-[44] items-center gap-[10] rounded-xl border border-theme-outline bg-theme-surface pl-[14] pr-3">
            <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
            <native:bare-text-input ref="suppliers-search" native:model.debounce.400ms="search" placeholder="Nom, contact ou email…" a11y-label="Rechercher un fournisseur" class="flex-1 text-[15]" />
        </row>

        <column class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm">
            @forelse ($suppliers as $supplier)
                <pressable ref="supplier-{{ $supplier['id'] }}" class="w-full px-[14] py-3" @press="select({{ $supplier['id'] }})">
                    <row class="w-full items-center gap-3">
                        <column class="h-[42] w-[42] items-center justify-center rounded-xl bg-theme-primary-soft">
                            <text font="bold" class="text-sm text-theme-primary-fg">{{ $this->initials($supplier['name']) }}</text>
                        </column>
                        <column class="flex-1 gap-[2]">
                            <text ref="supplier-{{ $supplier['id'] }}-name" font="semibold" class="text-[15] text-theme-on-surface">{{ $supplier['name'] }}</text>
                            <text class="text-xs text-theme-on-surface-variant" :max-lines="1">{{ collect([$supplier['contact_name'] ?? null, $supplier['email'] ?? null, $supplier['phone'] ?? null])->filter()->implode(' · ') ?: 'Aucun contact renseigné' }}</text>
                        </column>
                        @if (($supplier['active_orders_count'] ?? 0) > 0)
                            <column class="rounded-md bg-theme-info-soft px-2 py-[2]">
                                <text font="semibold" class="text-xs text-theme-info-fg">{{ $supplier['active_orders_count'] }} en cours</text>
                            </column>
                        @endif
                        <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="14" class="text-theme-on-surface-variant" />
                    </row>
                </pressable>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @empty
                @if (! $lastApiError)
                    <text ref="suppliers-empty" class="p-4 text-sm text-theme-on-surface-variant">Aucun fournisseur trouvé.</text>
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
<native:fab ref="suppliers-add" icon="plus" label="Nouveau fournisseur" corner-radius="18" edge-offset="20" bottom-offset="20" @tap="goToCreate" a11y-label="Ajouter un fournisseur" />
