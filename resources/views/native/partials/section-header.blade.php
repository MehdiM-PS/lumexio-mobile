{{-- Title row above a grouped card, the way Health and Fitness head their
sections: a display-font title on the leading edge and, trailing, either a
text link to the full page or a short note. Params: $title, $link (route,
optional), $linkLabel (optional), $note (optional). --}}
<row class="w-full items-end justify-between gap-3 px-1 pt-4">
    <text font="display" class="flex-1 text-[22] leading-[28px] tracking-tight text-theme-on-background" :max-lines="1">{{ $title }}</text>
    @if (filled($link ?? null))
        <pressable class="py-1 pl-2" @navigate="$link" a11y-label="{{ $linkLabel }}">
            <text font="semibold" class="text-[15] text-theme-primary-fg">{{ $linkLabel }}</text>
        </pressable>
    @elseif (filled($note ?? null))
        <text class="text-[13] text-theme-on-surface-variant">{{ $note }}</text>
    @endif
</row>
