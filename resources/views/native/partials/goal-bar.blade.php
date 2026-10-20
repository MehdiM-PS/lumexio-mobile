{{-- Goal progress track: realised fill, the projection as a soft band
behind it, and a thin ink tick at "expected to date" that overhangs the
track by 4pt on each side. Params: $bars (GoalPresenter::bars()),
$tone (GoalPresenter::status()), $trackHeight (default 10). --}}
@php $trackHeight = $trackHeight ?? 10; @endphp
<column class="relative w-full h-[{{ $trackHeight + 8 }}]">
    <column class="absolute top-[4] left-[0] right-[0] h-[{{ $trackHeight }}] rounded-full bg-theme-surface-variant" />
    @if ($bars['projected'] > 0)
        <row class="absolute top-[4] left-[0] right-[0] h-[{{ $trackHeight }}]">
            @include('native.partials.bar-fill', ['percent' => $bars['projected'], 'class' => 'h-full rounded-full bg-theme-'.($tone['soft']).' border border-theme-'.($tone['dot'])])
        </row>
    @endif
    @if ($bars['actual'] > 0)
        <row class="absolute top-[4] left-[0] right-[0] h-[{{ $trackHeight }}]">
            @include('native.partials.bar-fill', ['percent' => $bars['actual'], 'class' => 'h-full rounded-full bg-theme-'.($tone['dot'])])
        </row>
    @endif
    @if ($bars['expected'] > 0)
        <row class="absolute top-[0] left-[0] right-[0] h-[{{ $trackHeight + 8 }}]">
            @include('native.partials.bar-fill', ['percent' => $bars['expected'], 'class' => 'h-full'])
            <column class="w-[2] h-full rounded-[2] bg-theme-on-surface" />
        </row>
    @endif
</column>
