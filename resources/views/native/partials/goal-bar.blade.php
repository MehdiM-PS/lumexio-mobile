{{-- Goal progress track: realised fill, the projection as a soft band
behind it, and a thin ink tick at "expected to date" that overhangs the
track by 4pt on each side. Params: $bars (GoalPresenter::bars()),
$tone (GoalPresenter::status()), $trackHeight (default 10).

The layers are full-size children of a stack, which overlays them in
flow: absolutely positioned layers stretched with left-0/right-0 rendered
zero-width on device, hiding the whole bar. --}}
@php $trackHeight = $trackHeight ?? 10; @endphp
<stack class="w-full h-[{{ $trackHeight + 8 }}]">
    <column class="w-full h-full py-[4]">
        <column class="w-full h-full rounded-full bg-theme-surface-variant" />
    </column>
    @if ($bars['projected'] > 0)
        <row class="w-full h-full py-[4]">
            @include('native.partials.bar-fill', ['percent' => $bars['projected'], 'class' => 'h-full rounded-full bg-theme-'.($tone['soft']).' border border-theme-'.($tone['dot'])])
        </row>
    @endif
    @if ($bars['actual'] > 0)
        <row class="w-full h-full py-[4]">
            @include('native.partials.bar-fill', ['percent' => $bars['actual'], 'class' => 'h-full rounded-full bg-theme-'.($tone['dot'])])
        </row>
    @endif
    @if ($bars['expected'] > 0)
        <row class="w-full h-full">
            @include('native.partials.bar-fill', ['percent' => $bars['expected'], 'class' => 'h-full'])
            <column class="w-[2] h-full rounded-[2] bg-theme-on-surface" />
        </row>
    @endif
</stack>
