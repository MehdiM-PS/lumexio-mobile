<refreshable fill @refresh="refresh">
    <column fill class="bg-theme-background gap-3 p-4">
        @if ($lastApiError)
            <row ref="reco-actioned-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full gap-2">
            @forelse ($recommendations as $rec)
                <column class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                    <text class="text-base font-semibold text-theme-on-surface">{{ $rec['title'] }}</text>
                    <row class="w-full">
                        @php($outcome = \App\Support\RecommendationOutcome::for($rec['actioned_status'] ?? null))
                        <row ref="reco-{{ $rec['id'] }}-status-{{ $rec['actioned_status'] ?? 'monitoring' }}" class="items-center rounded-full px-[10] py-[3] {{ $outcome['classes'] }}">
                            <text class="text-xs font-semibold">{{ $outcome['label'] }}</text>
                        </row>
                    </row>
                    <text class="text-sm text-theme-on-surface-variant">{{ $rec['description'] }}</text>
                    @if ($this->canAct())
                        <button ref="reco-{{ $rec['id'] }}-reopen" variant="secondary" @press="reopen({{ $rec['id'] }})">Rouvrir</button>
                    @endif
                </column>
            @empty
                @if (! $lastApiError)
                    <text ref="reco-actioned-empty" class="text-sm text-theme-on-surface-variant">Aucune recommandation traitée.</text>
                @endif
            @endforelse
        </column>
    </column>
</refreshable>
