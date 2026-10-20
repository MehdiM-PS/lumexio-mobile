@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\AbandonedCarts')
@php
    $card = 'w-full rounded-2xl bg-theme-surface border border-theme-card-line shadow-sm';
    $summary = $this->summary();
    $level = $this->level($summary['rate']);
    $weeks = $this->weeks();
    $recoveryRate = AbandonedCarts::RECOVERY_RATES[$recoveryIndex];
    $count = fn ($value) => number_format((int) $value, 0, ',', ' ');
@endphp
<refreshable @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="bold" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Ventes</text>

        @include('native.partials.sales-sections', ['active' => 'carts'])

        @if ($lastApiError)
            <row ref="carts-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @include('native.partials.segmented', [
            'ref' => 'carts-period',
            'options' => array_values(AbandonedCarts::PERIODS),
            'selected' => $this->periodIndex(),
            'method' => 'setPeriod',
            'height' => 34,
        ])

        <column ref="carts-rate" class="w-full rounded-[20] bg-theme-surface border border-theme-card-line shadow-sm p-[18]">
            <row class="w-full items-center justify-between">
                <text font="medium" class="text-xs uppercase tracking-wide text-theme-on-surface-variant">Taux d'abandon</text>
                <row class="items-center gap-[5] rounded-md bg-theme-{{ $level['soft'] }} px-2 py-[2]">
                    <column class="h-[6] w-[6] rounded-full bg-theme-{{ $level['dot'] }}" />
                    <text font="semibold" class="text-xs text-theme-{{ $level['fg'] }}">{{ $level['label'] }}</text>
                </row>
            </row>
            <row class="w-full mt-2 items-end gap-4">
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="text-[44] leading-none tracking-tight text-theme-on-surface">{{ $summary['rate'] }} %</text>
                <text class="pb-1 text-[13] text-theme-ink-muted">{{ $count($summary['abandoned']) }} paniers abandonnés</text>
            </row>
            <row class="w-full h-[10] mt-[14] gap-[2]">
                @if ($summary['ordered'] > 0)
                    @include('native.partials.bar-fill', ['percent' => $summary['total'] > 0 ? round($summary['ordered'] / $summary['total'] * 100, 1) : 0, 'class' => 'h-full rounded-full bg-theme-chart'])
                @endif
                @if ($summary['abandoned'] > 0)
                    <column class="flex-1 h-full rounded-full bg-theme-warning" />
                @endif
            </row>
            <row class="w-full mt-[6] justify-between">
                <row class="items-center gap-[6]">
                    <column class="h-[8] w-[8] rounded-full bg-theme-chart" />
                    <text class="text-xs text-theme-on-surface-variant">{{ $count($summary['ordered']) }} commandés</text>
                </row>
                <row class="items-center gap-[6]">
                    <column class="h-[8] w-[8] rounded-full bg-theme-warning" />
                    <text class="text-xs text-theme-on-surface-variant">{{ $count($summary['abandoned']) }} abandonnés</text>
                </row>
            </row>
        </column>

        <row class="w-full gap-2">
            <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3">
                <text class="text-[11] text-theme-on-surface-variant">Paniers totaux</text>
                <text font="bold" class="mt-1 text-[17] text-theme-on-surface">{{ $count($summary['total']) }}</text>
                <text class="text-[11] text-theme-on-surface-variant">dont {{ $count($summary['ordered']) }} commandés</text>
            </column>
            <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3">
                <text class="text-[11] text-theme-on-surface-variant">Manque à gagner</text>
                <text ref="carts-lost" font="bold" class="mt-1 text-[17] text-theme-danger-fg">{{ Money::format($summary['lost'], 0) }}</text>
                <text class="text-[11] text-theme-on-surface-variant">sur la période</text>
            </column>
            <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3">
                <text class="text-[11] text-theme-on-surface-variant">Panier moy. abandonné</text>
                <text font="bold" class="mt-1 text-[17] text-theme-on-surface">{{ Money::format($summary['average']) }}</text>
            </column>
        </row>

        @if ($summary['rate'] >= 50)
            <row ref="carts-high-rate" class="w-full items-start gap-[10] rounded-[14] bg-theme-danger-soft px-[14] py-3">
                <native:icon :ios="Ios::ExclamationmarkTriangle" :android="AndroidOutlined::Warning" :size="18" class="text-theme-danger-fg" />
                <column class="flex-1">
                    <text font="bold" class="text-[13] leading-[18px] text-theme-danger-fg">Taux d'abandon élevé ({{ $summary['rate'] }} %)</text>
                    <text class="text-[13] leading-[18px] text-theme-danger-fg">{{ $summary['rate'] }} % des paniers ne sont pas convertis en commandes. Vérifiez le processus de paiement, les frais de livraison et les options de paiement.</text>
                </column>
            </row>
        @endif

        @if ($weeks !== [])
            <column ref="carts-weeks" class="{{ $card }} p-4">
                <text font="semibold" class="text-base text-theme-on-surface">Évolution des paniers</text>
                <row class="mt-[6] flex-wrap gap-3">
                    <row class="items-center gap-[6]">
                        <column class="h-[8] w-[8] rounded-[2] bg-theme-chart" />
                        <text class="text-xs text-theme-ink-muted">Commandés</text>
                    </row>
                    <row class="items-center gap-[6]">
                        <column class="h-[8] w-[8] rounded-[2] bg-theme-warning" />
                        <text class="text-xs text-theme-ink-muted">Abandonnés</text>
                    </row>
                    <row class="items-center gap-[6]">
                        <column class="h-[2] w-[14] bg-theme-destructive" />
                        <text class="text-xs text-theme-ink-muted">Manque à gagner</text>
                    </row>
                </row>
                <column class="relative w-full h-[130] mt-[14]">
                    <row class="absolute left-[0] right-[0] bottom-[0] h-[130] items-end gap-2">
                        @foreach ($weeks as $week)
                            <column class="flex-1 h-[{{ $week['height'] }}] gap-[2]">
                                @if ($week['abandonedHeight'] > 0)
                                    <column class="w-full h-[{{ $week['abandonedHeight'] }}] rounded-[4] bg-theme-warning" />
                                @endif
                                <column class="w-full flex-1 rounded-[2] bg-theme-chart" />
                            </column>
                        @endforeach
                    </row>
                    <column class="absolute left-[0] right-[0] bottom-[0] h-[1] bg-theme-outline" />
                    <native:lumexio-chart
                        ref="carts-lost-line"
                        type="line"
                        :labels="array_fill(0, count($weeks), '')"
                        :series="[['name' => 'Manque à gagner', 'data' => array_column($weeks, 'lost'), 'color' => '#DC2626', 'dashed' => true]]"
                        :unit="' '.Money::symbol()"
                        :axis="false"
                        :grid="false"
                        :zoom="false"
                        :legend="false"
                        :centered="true"
                        a11y-label="Manque à gagner par semaine"
                        class="absolute left-[0] right-[0] top-[0] h-[130]"
                    />
                </column>
                <row class="w-full mt-[6] gap-2">
                    @foreach ($weeks as $week)
                        <text class="flex-1 text-center text-[11] text-theme-on-surface-variant">{{ $week['label'] }}</text>
                    @endforeach
                </row>
            </column>
        @endif

        <column ref="carts-recovery" class="w-full rounded-[20] bg-theme-hero p-[18]">
            <text font="medium" class="text-xs uppercase tracking-wide text-white/80">Potentiel de récupération</text>
            <row class="mt-3 gap-[6]">
                @foreach (AbandonedCarts::RECOVERY_RATES as $index => $rate)
                    <pressable ref="carts-recovery-{{ $index }}" class="h-[32] px-[14] items-center justify-center rounded-full border border-white/35 {{ $index === $recoveryIndex ? 'bg-white' : '' }}" @press="setRecovery({{ $index }})">
                        <text font="semibold" class="text-[13] {{ $index === $recoveryIndex ? 'text-theme-primary-fg' : 'text-white' }}">{{ $rate }} %</text>
                    </pressable>
                @endforeach
            </row>
            <text ref="carts-recovery-amount" font="bold" class="mt-[14] text-4xl tracking-tight text-white">+{{ Money::format($summary['lost'] * $recoveryRate / 100, 0) }}</text>
            <text class="mt-[2] text-[13] text-white/85">soit {{ $count(round($summary['abandoned'] * $recoveryRate / 100)) }} commandes récupérées sur la période</text>
        </column>

        <column ref="carts-actions" class="w-full rounded-2xl bg-theme-primary-soft p-4">
            <row class="items-center gap-2">
                <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="16" class="text-theme-primary-fg" />
                <text font="semibold" class="text-base text-theme-primary-fg">Actions recommandées</text>
            </row>
            @foreach (AbandonedCarts::ACTIONS as $index => $action)
                <row class="w-full mt-[10] gap-[10] items-start">
                    <column class="h-[22] w-[22] items-center justify-center rounded-full bg-theme-surface">
                        <text font="bold" class="text-xs text-theme-primary-fg">{{ $index + 1 }}</text>
                    </column>
                    <text class="flex-1 text-[13] leading-[19px] text-theme-on-surface">{{ $action }}</text>
                </row>
            @endforeach
        </column>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
