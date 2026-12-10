@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Alerts')
@php
    $typeIcons = [
        'stock_low' => [Ios::Shippingbox, AndroidOutlined::Inventory2],
        'order_stuck' => [Ios::ClockCircle, AndroidOutlined::Schedule],
        'sales_drop' => [Ios::ArrowDownRight, AndroidOutlined::TrendingDown],
        'negative_margin' => [Ios::EurosignCircle, AndroidOutlined::EuroSymbol],
        'seo_position_drop' => [Ios::Magnifyingglass, AndroidOutlined::Search],
        'supplier_order_stale' => [Ios::DocText, AndroidOutlined::Assignment],
        'pattern_detected' => [Ios::Bolt, AndroidOutlined::Bolt],
        'churn_spike' => [Ios::Person2, AndroidOutlined::Group],
    ];
    $rows = $this->rows();
@endphp
{{-- Pushed from the header bell into a fresh native_root_stack, hence the
explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="Alertes" subtitle="{{ $stats['unread'] ?? 0 }} non lues" back />

<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-3 pb-10 gap-4">
        <column class="w-full">
            <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Alertes</text>
            <text class="mt-[6] text-[13] leading-[19px] text-theme-ink-muted">Signaux détectés automatiquement : stock, commandes, ventes et marges.</text>
        </column>

        @if ($lastApiError)
            <row ref="alerts-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-2">
            @foreach ($this->statTiles() as $tile)
                <pressable ref="alerts-stat-{{ $tile['key'] }}" class="flex-1 p-[10] rounded-[14] bg-theme-surface {{ $tile['active'] ? 'border-theme-primary' : 'border-theme-card-line' }} border-[1.5]" @press="pickTile('{{ $tile['key'] }}')" a11y-label="{{ $tile['label'] }} : {{ $tile['count'] }}">
                    <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="text-xl text-theme-{{ $tile['tone'] }}">{{ $tile['count'] }}</text>
                    <text font="medium" class="mt-[2] text-[11] text-theme-on-surface-variant" :max-lines="1">{{ $tile['label'] }}</text>
                </pressable>
            @endforeach
        </row>

        <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
            <row class="gap-2">
                <pressable ref="alerts-severity-all" class="h-[34] px-[14] items-center justify-center rounded-full border {{ $severityFilter === null ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setSeverityFilter(null)">
                    <row class="items-center gap-[6]">
                        <column class="h-[7] w-[7] rounded-full bg-theme-line-strong" />
                        <text font="semibold" class="text-[13] {{ $severityFilter === null ? 'text-theme-background' : 'text-theme-ink-muted' }}">Toutes sévérités</text>
                    </row>
                </pressable>
                @foreach (Alerts::SEVERITIES as $key => $severity)
                    @php $isActive = $severityFilter === $key; @endphp
                    <pressable ref="alerts-severity-{{ $key }}" class="h-[34] px-[14] items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setSeverityFilter('{{ $key }}')">
                        <row class="items-center gap-[6]">
                            <column class="h-[7] w-[7] rounded-full bg-theme-{{ $severity['dot'] }}" />
                            <text font="semibold" class="text-[13] {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $severity['label'] }}</text>
                        </row>
                    </pressable>
                @endforeach
            </row>
        </scroll-view>

        <row class="w-full items-center gap-2">
            <column class="flex-1">
                <native:select ref="alerts-type-filter" :value="$this->typeFilterValue()" :options="$this->typeFilterOptions()" @change="setTypeFilter" a11y-label="Type" />
            </column>
            <pressable ref="alerts-unread-only" class="h-[42] px-3 items-center justify-center rounded-full border {{ $unreadOnly ? 'bg-theme-primary-soft border-theme-primary' : 'bg-theme-surface border-theme-outline' }}" @press="toggleUnreadOnly" a11y-label="Non lues seulement" a11y-hint="{{ $unreadOnly ? 'Activé' : 'Désactivé' }}">
                <text font="semibold" class="text-[13] {{ $unreadOnly ? 'text-theme-primary-fg' : 'text-theme-ink-muted' }}">Non lues seulement</text>
            </pressable>
        </row>

        <row class="w-full justify-between">
            <pressable ref="alerts-mark-all-read" class="h-[36] px-[2] justify-center" @press="markAllAsRead">
                <row class="items-center gap-[6]">
                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="16" class="text-theme-primary-fg" />
                    <text font="semibold" class="text-[13] text-theme-primary-fg">Tout marquer comme lu</text>
                </row>
            </pressable>
            <pressable ref="alerts-delete-read" class="h-[36] px-[2] justify-center" @press="confirmDeleteRead">
                <row class="items-center gap-[6]">
                    <native:icon :ios="Ios::Trash" :android="AndroidOutlined::Delete" :size="16" class="text-theme-danger-fg" />
                    <text font="semibold" class="text-[13] text-theme-danger-fg">Supprimer les lues</text>
                </row>
            </pressable>
        </row>

        <column class="w-full gap-[10]">
            @forelse ($rows as $alert)
                @php [$ios, $android] = $typeIcons[$alert['type']] ?? [Ios::BellCircle, AndroidOutlined::Notifications]; @endphp
                <row ref="alert-{{ $alert['id'] }}" class="w-full gap-3 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                    <column ref="alert-{{ $alert['id'] }}-dot" class="h-[36] w-[36] items-center justify-center rounded-[11] bg-theme-{{ $alert['tone']['soft'] }}">
                        <native:icon :ios="$ios" :android="$android" :size="18" class="text-theme-{{ $alert['tone']['fg'] }}" />
                    </column>
                    <column class="flex-1">
                        <row class="w-full flex-wrap items-center gap-[6]">
                            <text font="{{ $alert['is_read'] ? 'semibold' : 'bold' }}" class="text-sm text-theme-on-surface">{{ $alert['title'] }}</text>
                            @if (! $alert['is_read'])
                                <column class="shrink-0 rounded-[5] bg-theme-primary px-[6] py-[1]">
                                    <text font="bold" class="text-[10] text-theme-on-primary" :max-lines="1">Non lue</text>
                                </column>
                            @endif
                        </row>
                        <text class="mt-[3] text-[13] leading-[18px] text-theme-ink-muted">{{ $alert['message'] }}</text>
                        <row class="w-full mt-2 flex-wrap items-center gap-[6]">
                            <text ref="alert-{{ $alert['id'] }}-meta" class="text-xs text-theme-on-surface-variant">{{ $alert['date'] }} · {{ $alert['label'] }}</text>
                            @if ($alert['is_sent'] ?? false)
                                <row class="items-center gap-[3] rounded-[5] bg-theme-surface-variant px-[6] py-[1]">
                                    <native:icon :ios="Ios::Paperplane" :android="AndroidOutlined::Send" :size="11" class="text-theme-ink-muted" />
                                    <text font="semibold" class="text-xs text-theme-ink-muted">Notifié</text>
                                </row>
                            @endif
                        </row>
                    </column>
                    @if (! $alert['is_read'])
                        <pressable ref="alert-{{ $alert['id'] }}-mark-read" class="self-center h-[40] w-[40] items-center justify-center rounded-xl border border-theme-outline bg-theme-surface" @press="markAsRead({{ $alert['id'] }})" a11y-label="Marquer lu : {{ $alert['title'] }}">
                            <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="18" class="text-theme-primary-fg" />
                        </pressable>
                    @endif
                </row>
            @empty
                @if (! $lastApiError)
                    <column ref="alerts-empty" class="w-full items-center px-5 py-12">
                        <column class="h-[64] w-[64] items-center justify-center rounded-full bg-theme-success-soft border-theme-success border-[2]">
                            <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="28" class="text-theme-success-fg" />
                        </column>
                        <text font="semibold" class="mt-4 text-center text-base text-theme-on-surface">{{ $this->isFiltered() ? 'Aucune alerte ne correspond à ces filtres' : 'Aucune alerte pour le moment' }}</text>
                        <text class="mt-1 text-center text-sm text-theme-ink-muted">{{ $this->isFiltered() ? 'Modifiez ou réinitialisez les filtres pour voir les autres alertes.' : 'Tout va bien !' }}</text>
                    </column>
                @endif
            @endforelse
        </column>

        <native:bottom-sheet ref="alerts-delete-sheet" :visible="$confirmingDelete" detents="medium" @dismiss="cancelDeleteRead">
            <column class="w-full px-5 pt-6 pb-5">
                <column class="h-[48] w-[48] items-center justify-center rounded-[14] bg-theme-danger-soft">
                    <native:icon :ios="Ios::Trash" :android="AndroidOutlined::Delete" :size="24" class="text-theme-danger-fg" />
                </column>
                <text font="semibold" class="mt-4 text-lg text-theme-on-surface">Supprimer toutes les alertes lues ?</text>
                <text class="mt-[6] text-sm leading-[20px] text-theme-ink-muted">{{ $this->readCount() }} alerte(s) déjà lue(s) seront définitivement supprimées. Les alertes non lues sont conservées.</text>
                <row class="w-full mt-5 gap-[10]">
                    <pressable ref="alerts-delete-cancel" class="flex-1 h-[50] items-center justify-center rounded-[14] border border-theme-outline bg-theme-surface" @press="cancelDeleteRead">
                        <text font="semibold" class="text-[15] text-theme-on-surface">Annuler</text>
                    </pressable>
                    <pressable ref="alerts-delete-confirm" class="flex-1 h-[50] items-center justify-center rounded-full bg-theme-destructive" @press="deleteRead">
                        <text font="semibold" class="text-[15] text-white">Supprimer</text>
                    </pressable>
                </row>
            </column>
        </native:bottom-sheet>
    </column>
</refreshable>
