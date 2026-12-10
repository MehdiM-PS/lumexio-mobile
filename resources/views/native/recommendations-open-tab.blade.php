<refreshable fill @refresh="refresh">
    <column fill class="bg-theme-background gap-3 p-4">
        @if ($lastApiError)
            <row ref="reco-open-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-3">
            <column class="flex-1 gap-1 rounded-3xl bg-theme-surface p-4">
                <text class="text-xs text-theme-on-surface-variant">Total</text>
                <text ref="reco-stats-total" class="text-xl font-bold text-theme-on-surface">{{ $stats['total'] }}</text>
            </column>
            <column class="flex-1 gap-1 rounded-3xl bg-theme-surface p-4">
                <text class="text-xs text-theme-on-surface-variant">Priorité haute</text>
                <text ref="reco-stats-high-priority" class="text-xl font-bold text-theme-destructive">{{ $stats['high_priority'] }}</text>
            </column>
        </row>

        <row class="w-full gap-2">
            <chip ref="reco-priority-all" label="Toutes" :selected="$priorityFilter === 'all'" @change="setPriorityFilter('all')" />
            <chip ref="reco-priority-high" label="Haute" :selected="$priorityFilter === 'high'" @change="setPriorityFilter('high')" />
            <chip ref="reco-priority-medium" label="Moyenne" :selected="$priorityFilter === 'medium'" @change="setPriorityFilter('medium')" />
            <chip ref="reco-priority-low" label="Basse" :selected="$priorityFilter === 'low'" @change="setPriorityFilter('low')" />
        </row>

        @forelse ($this->groupedRecommendations() as $groupKey => $items)
            <text ref="reco-group-{{ $groupKey }}-heading" class="text-xl text-theme-on-background" font="heading">
                {{ $items->first()['group_label'] }}
            </text>
            <column class="w-full gap-2">
                @foreach ($items as $rec)
                    <column ref="reco-{{ $rec['id'] }}-card" class="w-full gap-2 rounded-3xl border-2 border-[{{ $rec['priority'] === 'high' ? '#FF6B4A' : ($rec['priority'] === 'medium' ? '#B7D63C' : '#C9C2B0') }}] bg-theme-surface p-4">
                        <row class="w-full items-start justify-between gap-2">
                            <text class="flex-1 text-base font-semibold text-theme-on-surface">{{ $rec['title'] }}</text>
                            @php($freshness = $this->freshnessLabel($rec))
                            @if ($freshness !== null)
                                <row class="items-center rounded-full px-[10] py-[3] {{ $freshness === 'Nouveau' ? 'bg-[#D4F25C]' : 'bg-theme-surface-variant' }}">
                                    <text ref="reco-{{ $rec['id'] }}-new-badge" class="text-xs font-semibold {{ $freshness === 'Nouveau' ? 'text-[#17170F]' : 'text-theme-on-surface-variant' }}">{{ $freshness }}</text>
                                </row>
                            @endif
                        </row>
                        @if (filled($rec['ref'] ?? null))
                            <text ref="reco-{{ $rec['id'] }}-ref" class="text-xs text-theme-on-surface-variant">Réf : {{ $rec['ref'] }}</text>
                        @endif
                        <text class="text-sm text-theme-on-surface-variant">{{ $rec['description'] }}</text>
                        @foreach ($rec['data_fields'] ?? [] as $field)
                            <text class="text-xs text-theme-on-surface-variant">{{ $field['label'] }} : {{ $field['value'] }}</text>
                        @endforeach
                        @if (! empty($rec['actions']))
                            <column ref="reco-{{ $rec['id'] }}-actions" class="w-full gap-1 rounded-2xl bg-theme-surface-variant px-3 py-[10]">
                                <text class="text-xs font-semibold text-theme-on-surface">{{ count($rec['actions']) > 1 ? 'Actions recommandées' : 'Action recommandée' }}</text>
                                @foreach ($rec['actions'] as $action)
                                    <text class="text-sm text-theme-on-surface">• {{ $action }}</text>
                                @endforeach
                            </column>
                        @endif
                        @if ($this->canAct())
                            <row class="w-full gap-2">
                                <button ref="reco-{{ $rec['id'] }}-done" variant="primary" @press="markDone({{ $rec['id'] }})">Fait</button>
                                <button ref="reco-{{ $rec['id'] }}-reject" variant="secondary" @press="reject({{ $rec['id'] }})">Pas intéressé</button>
                            </row>
                        @endif
                    </column>
                @endforeach
            </column>
        @empty
            @if (! $lastApiError)
                <text ref="reco-open-empty" class="text-sm text-theme-on-surface-variant">Aucune recommandation pour le moment.</text>
            @endif
        @endforelse
    </column>
</refreshable>
