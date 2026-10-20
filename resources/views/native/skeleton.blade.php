{{-- Loading frame for #[Lazy] screens (LoadsFromCache): the shape of a tab
screen — header pill, title, KPI tiles, two cards — pulsing between full
and half opacity. Only shown the first time a screen loads, before any of
its data is cached on the device. --}}
<column fill class="w-full px-5 pt-2 gap-4 bg-theme-background">
    <row class="w-full items-center justify-between">
        <column class="h-[40] w-[150] rounded-full bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
        <row class="gap-2">
            <column class="h-[44] w-[44] rounded-full bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
            <column class="h-[44] w-[44] rounded-full bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
        </row>
    </row>
    <column class="h-[34] w-[200] mt-2 rounded-[10] bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
    @foreach (range(1, 2) as $row)
        <row class="w-full gap-3">
            <column class="flex-1 h-[96] rounded-2xl bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
            <column class="flex-1 h-[96] rounded-2xl bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
        </row>
    @endforeach
    <column class="w-full h-[180] rounded-2xl bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
    <column class="w-full h-[120] rounded-2xl bg-theme-surface-variant opacity-50" animate-loop="true" animate-duration="900" />
</column>
