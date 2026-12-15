{{-- Thin indeterminate bar shown while a background fetch runs
(HandlesApiErrors::fetchApi()), so a tap answers on the same frame. Its
default negative margins tuck it into the 16pt gap of a `gap-4` column, and
it keeps its 3pt when idle, so the content around it never moves.
Params: $busy, $ref (optional), $class (optional, replaces the margins). --}}
<column ref="{{ $ref ?? 'loading-bar' }}" class="w-full h-[3] {{ $class ?? '-mt-[10] -mb-[9]' }}">
    @if ($busy)
        <native:progress-bar indeterminate a11y-label="Chargement" class="w-full h-[3]" />
    @endif
</column>
