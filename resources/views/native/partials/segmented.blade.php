{{-- The mockups' segmented control: a muted track holding equal-width
segments, the selected one raised on a surface pill. Drawn by hand rather
than with <button-group>, whose native control can't take these colors.
Params: $ref, $options (list of labels, or label => count), $selected
(index), $method (component method receiving the index), $height (default 36). --}}
@php $segmentHeight = $height ?? 36; @endphp
<row ref="{{ $ref }}" class="w-full gap-1 p-1 rounded-xl bg-theme-surface-variant">
    @foreach (array_values($options) as $index => $label)
        @php $isSelected = $index === $selected; @endphp
        <pressable ref="{{ $ref }}-{{ $index }}" class="flex-1 h-[{{ $segmentHeight }}] items-center justify-center rounded-lg {{ $isSelected ? 'bg-theme-surface shadow-sm' : '' }}" @press="{{ $method }}({{ $index }})" a11y-label="{{ $label }}">
            <text font="{{ $isSelected ? 'semibold' : 'medium' }}" class="text-[13] {{ $isSelected ? 'text-theme-on-surface' : 'text-theme-on-surface-variant' }}">{{ $label }}</text>
        </pressable>
    @endforeach
</row>
