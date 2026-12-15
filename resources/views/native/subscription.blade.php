@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $hero = $this->hero();
    $card = 'w-full rounded-[22] bg-theme-surface';
@endphp
{{-- Pushed from the account sheet into a fresh native_root_stack, hence
the explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="Abonnement" display-mode="large" back />

<scroll-view fill>
    <column class="w-full px-4 pt-2 pb-10 gap-3">

        @if ($lastApiError)
            <row ref="subscription-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column ref="subscription-hero" class="w-full rounded-[22] p-5 {{ $hero['locked'] ? 'bg-theme-danger-soft' : 'bg-theme-hero' }}">
            <row class="w-full items-center justify-between">
                <row class="items-center gap-2">
                    <column class="h-[30] w-[30] items-center justify-center rounded-[9] {{ $hero['locked'] ? 'bg-theme-destructive/12' : 'bg-white/16' }}">
                        <native:icon :ios="Ios::BoltFill" :android="AndroidOutlined::Bolt" :size="16" class="{{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-theme-hero-figure' }}" />
                    </column>
                    <text font="semibold" class="text-[15] {{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white/85' }}">Lumexio</text>
                </row>
                <row ref="subscription-status" class="items-center gap-[5] rounded-full px-[10] py-[3] {{ $hero['locked'] ? 'bg-theme-destructive' : ($hero['pill'] === 'Essai' ? 'bg-[#D4F25C]' : 'bg-white') }}">
                    <column class="h-[6] w-[6] rounded-full {{ $hero['locked'] ? 'bg-white' : ($hero['pill'] === 'Essai' ? 'bg-[#17170F]' : 'bg-[#17170F]') }}" />
                    <text font="bold" class="text-[12] {{ $hero['locked'] ? 'text-white' : ($hero['pill'] === 'Essai' ? 'text-[#17170F]' : 'text-[#17170F]') }}">{{ $hero['pill'] }}</text>
                </row>
            </row>
            <text ref="subscription-title" font="display" class="mt-[18] text-[26] tracking-tight {{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white' }}">{{ $hero['title'] }}</text>
            <text class="mt-1 text-[15] {{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white/80' }}">{{ $hero['subtitle'] }}</text>
            @if ($hero['trialPercent'] !== null)
                <row class="w-full h-[6] mt-[14] rounded-full bg-white/20">
                    @if ($hero['trialPercent'] > 0)
                        @include('native.partials.bar-fill', ['percent' => $hero['trialPercent'], 'class' => 'h-full rounded-full bg-theme-hero-figure'])
                    @endif
                </row>
            @endif
        </column>

        @if ($this->usage() !== [])
            @include('native.partials.section-header', ['title' => 'Utilisation du plan'])
            <column ref="subscription-usage" class="{{ $card }} p-4">
                <column class="w-full gap-4">
                    @foreach ($this->usage() as $quota)
                        <column class="w-full">
                            <row class="w-full justify-between gap-[10]">
                                <text class="flex-1 text-[16] text-theme-on-surface">{{ $quota['label'] }}</text>
                                <row class="items-end gap-1">
                                    <text font="semibold" class="text-[15] text-theme-on-surface">{{ $quota['value'] }}</text>
                                    <text class="text-[15] text-theme-on-surface-variant">/ {{ $quota['max'] }}</text>
                                </row>
                            </row>
                            <row class="w-full h-[8] mt-[6] rounded-full bg-theme-surface-variant">
                                @if ($quota['percent'] > 0)
                                    @include('native.partials.bar-fill', ['percent' => $quota['percent'], 'class' => 'h-full rounded-full '.($quota['warn'] ? 'bg-theme-warning' : 'bg-theme-primary')])
                                @endif
                            </row>
                        </column>
                    @endforeach
                </column>
            </column>
            <text class="px-4 text-[13] leading-[18px] text-theme-on-surface-variant">Vos boutiques Shopify sont facturées par Shopify et ne comptent pas dans votre offre Lumexio.</text>
        @endif

    </column>
</scroll-view>
