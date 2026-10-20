{{-- The mockups' 40×24 switch: primary track when on, line-strong when
off, white knob. Purely visual — the wrapping pressable carries the press
and the a11y label. Param: $on. --}}
<row class="h-[24] w-[40] p-[2] rounded-full {{ $on ? 'bg-theme-primary justify-end' : 'bg-theme-line-strong justify-start' }}">
    <column class="h-[20] w-[20] rounded-full bg-white shadow-sm" />
</row>
