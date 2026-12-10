<refreshable fill @refresh="refresh">
    <column fill class="bg-theme-background gap-3 p-4">
        @if ($lastApiError)
            <row ref="reco-rejected-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full gap-2">
            @forelse ($recommendations as $rec)
                <column class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                    <text ref="reco-{{ $rec['id'] }}-title" class="text-sm font-semibold text-theme-on-surface">{{ $rec['title'] }}</text>
                    <text class="text-sm text-theme-on-surface-variant">{{ $rec['description'] }}</text>
                    @if (filled($rec['rejected_at'] ?? null))
                        <text class="text-xs text-theme-on-surface-variant">Rejetée {{ \Carbon\Carbon::parse($rec['rejected_at'])->locale('fr')->diffForHumans() }}</text>
                    @endif
                    @if ($this->canAct())
                        <button ref="reco-{{ $rec['id'] }}-unreject" variant="secondary" @press="unreject({{ $rec['id'] }})">Restaurer</button>
                    @endif
                </column>
            @empty
                @if (! $lastApiError)
                    <text ref="reco-rejected-empty" class="text-sm text-theme-on-surface-variant">Aucune recommandation rejetée.</text>
                @endif
            @endforelse
        </column>
    </column>
</refreshable>
