<refreshable @refresh="refresh">
    <column fill class="bg-theme-background gap-4 p-4">
        @if ($lastApiError)
            <row ref="alerts-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        <text class="text-3xl text-theme-on-background" font="heading">Alertes</text>

        <row class="w-full gap-3">
            <column class="flex-1 gap-3 rounded-[28] bg-theme-primary p-5">
                <text class="text-xs font-medium text-theme-on-primary">Alertes ouvertes</text>
                <text ref="alerts-stat-total" class="text-4xl text-theme-secondary" font="heading">{{ $stats['total'] }}</text>
            </column>
            <column class="flex-1 gap-3 rounded-[28] bg-[#D4F25C] p-5">
                <text class="text-xs font-medium text-[#2C3509]">À traiter</text>
                <text ref="alerts-stat-action" class="text-4xl text-[#17170F]" font="heading">{{ $stats['action'] }}</text>
            </column>
        </row>
        <row class="w-full gap-3">
            <column class="flex-1 gap-3 rounded-[28] bg-[#FF6B4A] p-5">
                <text class="text-xs font-medium text-[#3B140B]">Incidents</text>
                <text ref="alerts-stat-incident" class="text-4xl text-[#17170F]" font="heading">{{ $stats['incident'] }}</text>
            </column>
            <column class="flex-1 gap-3 rounded-[28] bg-theme-surface p-5">
                <text class="text-xs font-medium text-theme-on-surface-variant">Signaux</text>
                <text ref="alerts-stat-signal" class="text-4xl text-theme-on-surface" font="heading">{{ $stats['signal'] }}</text>
            </column>
        </row>

        @if ($this->totalImpact() !== null)
            <text ref="alerts-total-impact" class="text-sm text-theme-on-surface-variant">
                Impact estimé : {{ \App\Support\Money::format($this->totalImpact(), $this->impactCurrency(), 0) }}
            </text>
        @endif

        <row class="w-full gap-2">
            <chip ref="alerts-level-all" label="Toutes" :selected="$levelFilter === null" @change="setLevelFilter(null)" />
            @foreach (\App\NativeComponents\Screens\Alerts::LEVEL_LABELS as $level => $levelLabel)
                <chip ref="alerts-level-{{ $level }}" label="{{ $levelLabel }}" :selected="$levelFilter === '{{ $level }}'" @change="setLevelFilter('{{ $level }}')" />
            @endforeach
        </row>

        @forelse ($this->visibleLevels() as $level => $groups)
            <column ref="alerts-level-section-{{ $level }}" class="w-full gap-3">
                <text class="text-xl text-theme-on-background" font="heading">{{ \App\NativeComponents\Screens\Alerts::LEVEL_LABELS[$level] }}</text>

                @foreach ($groups as $group)
                    <column ref="alert-group-{{ $group['type'] }}-{{ $group['shop']['public_id'] ?? 'account' }}" class="w-full gap-3 rounded-3xl bg-theme-surface p-4 {{ ($group['muted'] ?? false) ? 'opacity-60' : '' }}">
                        <row class="w-full items-start justify-between gap-2">
                            <column class="flex-1 gap-1">
                                <row class="items-center gap-2">
                                    <text class="text-base font-semibold text-theme-on-surface">{{ $group['label'] }}</text>
                                    <badge
                                        label="{{ $group['count'] }}"
                                        variant="{{ $level === 'incident' ? 'destructive' : ($level === 'action' ? 'accent' : 'primary') }}"
                                    />
                                </row>
                                @if (filled($group['shop']['name'] ?? null))
                                    <text class="text-xs text-theme-on-surface-variant">{{ $group['shop']['name'] }}</text>
                                @endif
                                @if ($group['muted'] ?? false)
                                    <text ref="alert-group-{{ $group['type'] }}-muted" class="text-xs text-theme-on-surface-variant">Notifications coupées</text>
                                @endif
                            </column>
                            @if (($group['impact_amount'] ?? 0) > 0 && filled($group['impact_formatted'] ?? null))
                                <column class="items-end gap-1">
                                    <text class="text-xs text-theme-on-surface-variant">Impact estimé</text>
                                    <text class="text-base text-theme-on-surface" font="heading-bold">{{ $group['impact_formatted'] }}</text>
                                </column>
                            @endif
                        </row>

                        @foreach ($group['items'] ?? [] as $item)
                            <column class="w-full gap-2 rounded-2xl bg-theme-surface-variant px-3 py-[10]">
                                <pressable ref="alert-{{ $item['id'] }}-open" class="w-full" @press="openItem({{ $item['id'] }})">
                                    <text ref="alert-{{ $item['id'] }}-label" class="text-sm text-theme-on-surface">
                                        {{ $item['label'] ?? $item['title'] }}@if (($item['impact_amount'] ?? 0) > 0 && filled($item['impact_formatted'] ?? null)) · {{ $item['impact_formatted'] }}@endif
                                    </text>
                                </pressable>
                                @if ($item['dismissible'] ?? false)
                                    <row class="w-full gap-2">
                                        <button ref="alert-{{ $item['id'] }}-snooze" variant="ghost" size="sm" @press="snooze({{ $item['id'] }})">Reporter 7 j</button>
                                        <button ref="alert-{{ $item['id'] }}-dismiss" variant="ghost" size="sm" @press="dismiss({{ $item['id'] }})">Ignorer</button>
                                    </row>
                                @endif
                            </column>
                        @endforeach

                        @if ($group['count'] > count($group['items'] ?? []))
                            <text class="text-xs text-theme-on-surface-variant">
                                + {{ $group['count'] - count($group['items'] ?? []) }} {{ $group['count'] - count($group['items'] ?? []) > 1 ? 'autres' : 'autre' }}
                            </text>
                        @endif
                    </column>
                @endforeach
            </column>
        @empty
            @if (! $lastApiError)
                <column ref="alerts-empty" class="w-full gap-1 rounded-3xl bg-theme-surface p-5">
                    <text class="text-lg text-theme-on-surface" font="heading-bold">Rien à traiter, tout tourne</text>
                    <text class="text-sm text-theme-on-surface-variant">Aucune alerte ouverte sur vos boutiques.</text>
                </column>
            @endif
        @endforelse
    </column>
</refreshable>
