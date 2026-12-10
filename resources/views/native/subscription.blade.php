@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $hero = $this->hero();
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
@endphp
{{-- Pushed from the account sheet into a fresh native_root_stack, hence
the explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="Abonnement" back />

<scroll-view fill>
    <column class="w-full px-5 pt-3 pb-10 gap-4">
        <column class="w-full">
            <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Abonnement</text>
            <text class="mt-1 text-[13] text-theme-ink-muted">Statut, plan, utilisation et factures.</text>
        </column>

        @if ($lastApiError)
            <row ref="subscription-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column ref="subscription-hero" class="w-full rounded-[28] p-5 shadow-sm {{ $hero['locked'] ? 'bg-theme-danger-soft' : 'bg-theme-hero' }}">
            <row class="w-full items-center justify-between">
                <row class="items-center gap-2">
                    <column class="h-[30] w-[30] items-center justify-center rounded-[9] {{ $hero['locked'] ? 'bg-theme-destructive/12' : 'bg-white/16' }}">
                        <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="16" class="{{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white' }}" />
                    </column>
                    <text font="semibold" class="text-xs uppercase tracking-widest {{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white/85' }}">Lumexio</text>
                </row>
                <row ref="subscription-status" class="items-center gap-[5] rounded-full px-[10] py-[3] {{ $hero['locked'] ? 'bg-theme-destructive' : ($hero['pill'] === 'Essai' ? 'bg-[#FDE68A]' : 'bg-white') }}">
                    <column class="h-[6] w-[6] rounded-full {{ $hero['locked'] ? 'bg-white' : ($hero['pill'] === 'Essai' ? 'bg-[#78350F]' : 'bg-[#264E4C]') }}" />
                    <text font="bold" class="text-xs {{ $hero['locked'] ? 'text-white' : ($hero['pill'] === 'Essai' ? 'text-[#78350F]' : 'text-[#264E4C]') }}">{{ $hero['pill'] }}</text>
                </row>
            </row>
            <text ref="subscription-title" font="display" class="mt-[18] text-[26] tracking-tight {{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white' }}">{{ $hero['title'] }}</text>
            <text class="mt-1 text-sm {{ $hero['locked'] ? 'text-theme-danger-fg' : 'text-white/85' }}">{{ $hero['subtitle'] }}</text>
            @if ($hero['trialPercent'] !== null)
                <row class="w-full h-[6] mt-[14] rounded-full bg-white/20">
                    @if ($hero['trialPercent'] > 0)
                        @include('native.partials.bar-fill', ['percent' => $hero['trialPercent'], 'class' => 'h-full rounded-full bg-white'])
                    @endif
                </row>
            @endif
        </column>

        @if ($this->usage() !== [])
            <column ref="subscription-usage" class="{{ $card }} p-4">
                <text font="semibold" class="text-base text-theme-on-surface">Utilisation du plan</text>
                <column class="w-full mt-[14] gap-[14]">
                    @foreach ($this->usage() as $quota)
                        <column class="w-full">
                            <row class="w-full justify-between gap-[10]">
                                <text class="flex-1 text-[13] text-theme-ink-muted">{{ $quota['label'] }}</text>
                                <row class="items-end gap-1">
                                    <text font="bold" class="text-[13] text-theme-on-surface">{{ $quota['value'] }}</text>
                                    <text class="text-[13] text-theme-on-surface-variant">/ {{ $quota['max'] }}</text>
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
                <row class="w-full mt-[14] items-start gap-[10] rounded-xl bg-theme-surface-variant p-3">
                    <native:icon :ios="Ios::InfoCircle" :android="AndroidOutlined::Info" :size="16" class="text-theme-ink-muted" />
                    <text class="flex-1 text-xs leading-[17px] text-theme-ink-muted">Vos boutiques Shopify sont facturées par Shopify et ne comptent pas dans votre offre Lumexio.</text>
                </row>
            </column>
        @endif

    </column>
</scroll-view>
