@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Boot')
{{-- Splash: fixed ink in both appearances (Bento), like the mockup. The
concentric rings sit in a stack, which centres every child on the same
point. --}}
<column fill class="bg-[#17170F]">
    <column class="w-full flex-1 items-center justify-center">
        <stack class="w-full h-[560]">
            @foreach ([640, 480, 340, 220] as $size)
                <column class="h-[{{ $size }}] w-[{{ $size }}] rounded-full border border-white/14" />
            @endforeach
            <column ref="boot-logo" class="h-[96] w-[96] items-center justify-center rounded-[28] bg-[#D4F25C] shadow-xl">
                <native:icon :ios="Ios::BoltFill" :android="AndroidOutlined::Bolt" :size="52" class="text-[#17170F]" />
            </column>
        </stack>
        <column class="w-full -mt-[40] items-center gap-[10]">
            <text font="display" class="text-[38] leading-none tracking-tight text-white">Lumexio</text>
            <row class="items-end gap-[6]">
                <text font="serif" class="text-2xl leading-[1.2] text-white/82">Vos ventes,</text>
                <text font="serif-italic" class="text-2xl leading-[1.2] text-[#D4F25C]">enfin prédictives.</text>
            </row>
        </column>
    </column>

    <column class="w-full safe-area-bottom items-center gap-[14] px-6 pb-[72]">
        @if ($lastApiError && ! $booting)
            <text ref="boot-error" class="text-center text-sm text-white">{{ $lastApiError }}</text>
            <pressable ref="boot-retry" class="h-[44] px-5 items-center justify-center rounded-full bg-[#D4F25C]" @press="retry">
                <text font="semibold" class="text-sm text-[#17170F]">Réessayer</text>
            </pressable>
        @else
            <column class="w-[120]">
                <progress-bar ref="boot-progress" indeterminate color="#D4F25C" track-color="#FFFFFF2E" class="w-full h-[3]" />
            </column>
            <text ref="boot-phrase" class="text-center text-[13] leading-[18px] text-white/82" content-transition="opacity">{{ Boot::PHRASES[$phraseIndex] }}</text>
        @endif
    </column>
</column>
