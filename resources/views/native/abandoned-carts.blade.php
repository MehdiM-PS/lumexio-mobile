@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\AbandonedCarts')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    $summary = $this->summary();
    $level = $this->level($summary['rate']);
    $weeks = $this->weeks();
    $recoveryRate = AbandonedCarts::RECOVERY_RATES[$recoveryIndex];
    $count = fn ($value) => number_format((int) $value, 0, ',', ' ');
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Ventes'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.sales-sections', ['active' => 'carts'])

        @if ($lastApiError)
            <row ref="carts-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <native:button-group ref="carts-period" class="w-full mt-1" :options="array_values(AbandonedCarts::PERIODS)" :value="$this->periodIndex()" @change="setPeriod" a11y-label="Période" />

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'carts-loading', 'class' => '-mt-[7] -mb-[8]'])

        <column ref="carts-rate" class="w-full rounded-[22] bg-theme-surface p-4">
            <row class="w-full items-center justify-between">
                <text font="semibold" class="text-[13] text-theme-on-surface-variant">Taux d'abandon</text>
                <row class="items-center gap-[5] rounded-full bg-theme-{{ $level['soft'] }} px-2 py-[3]">
                    <column class="h-[6] w-[6] rounded-full bg-theme-{{ $level['dot'] }}" />
                    <text font="semibold" class="text-[13] text-theme-{{ $level['fg'] }}">{{ $level['label'] }}</text>
                </row>
            </row>
            <row class="w-full mt-2 items-end gap-4">
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[44] leading-none tracking-tight text-theme-on-surface">{{ $summary['rate'] }} %</text>
                <text class="pb-1 text-[15] text-theme-ink-muted">{{ $count($summary['abandoned']) }} paniers abandonnés</text>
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
                    <text class="text-[13] text-theme-on-surface-variant">{{ $count($summary['ordered']) }} commandés</text>
                </row>
                <row class="items-center gap-[6]">
                    <column class="h-[8] w-[8] rounded-full bg-theme-warning" />
                    <text class="text-[13] text-theme-on-surface-variant">{{ $count($summary['abandoned']) }} abandonnés</text>
                </row>
            </row>
        </column>

        <column class="{{ $card }}">
            <row class="w-full items-center gap-3 px-4 py-[11]">
                <column class="flex-1 gap-0">
                    <text class="text-[16] text-theme-on-surface">Paniers totaux</text>
                    <text class="text-[13] text-theme-on-surface-variant">dont {{ $count($summary['ordered']) }} commandés</text>
                </column>
                <text font="display" class="text-[17] tracking-tight text-theme-on-surface">{{ $count($summary['total']) }}</text>
            </row>
            <column class="h-[1] ml-4 bg-theme-outline" />
            <row class="w-full items-center gap-3 px-4 py-[11]">
                <column class="flex-1 gap-0">
                    <text class="text-[16] text-theme-on-surface">Manque à gagner</text>
                    <text class="text-[13] text-theme-on-surface-variant">sur la période</text>
                </column>
                <text ref="carts-lost" font="display" class="text-[17] tracking-tight text-theme-danger-fg">{{ Money::format($summary['lost'], 0) }}</text>
            </row>
            <column class="h-[1] ml-4 bg-theme-outline" />
            <row class="w-full items-center gap-3 px-4 py-[11]">
                <text class="flex-1 text-[16] text-theme-on-surface">Panier moyen abandonné</text>
                <text font="display" class="text-[17] tracking-tight text-theme-on-surface">{{ Money::format($summary['average']) }}</text>
            </row>
        </column>

        @if ($summary['rate'] >= 50)
            <row ref="carts-high-rate" class="w-full items-start gap-3 rounded-[22] bg-theme-danger-soft p-4">
                <native:icon :ios="Ios::ExclamationmarkTriangleFill" :android="AndroidOutlined::Warning" :size="18" class="text-theme-danger-fg" />
                <column class="flex-1 gap-[2]">
                    <text font="semibold" class="text-[15] leading-[20px] text-theme-danger-fg">Taux d'abandon élevé ({{ $summary['rate'] }} %)</text>
                    <text class="text-[15] leading-[20px] text-theme-danger-fg">{{ $summary['rate'] }} % des paniers ne sont pas convertis en commandes. Vérifiez le processus de paiement, les frais de livraison et les options de paiement.</text>
                </column>
            </row>
        @endif

        @if ($weeks !== [])
            @include('native.partials.section-header', ['title' => 'Évolution des paniers'])
            <column ref="carts-weeks" class="{{ $card }} p-4">
                <row class="flex-wrap gap-3">
                    <row class="items-center gap-[6]">
                        <column class="h-[8] w-[8] rounded-[2] bg-theme-chart" />
                        <text class="text-[13] text-theme-ink-muted">Commandés</text>
                    </row>
                    <row class="items-center gap-[6]">
                        <column class="h-[8] w-[8] rounded-[2] bg-theme-warning" />
                        <text class="text-[13] text-theme-ink-muted">Abandonnés</text>
                    </row>
                    <row class="items-center gap-[6]">
                        <column class="h-[2] w-[14] bg-theme-destructive" />
                        <text class="text-[13] text-theme-ink-muted">Manque à gagner</text>
                    </row>
                </row>
                <column class="relative w-full h-[130] mt-[14]">
                    <row class="absolute left-0 right-0 bottom-0 h-[130] items-end gap-2">
                        @foreach ($weeks as $week)
                            <column class="flex-1 h-[{{ $week['height'] }}] gap-[2]">
                                @if ($week['abandonedHeight'] > 0)
                                    <column class="w-full h-[{{ $week['abandonedHeight'] }}] rounded-[4] bg-theme-warning" />
                                @endif
                                <column class="w-full flex-1 rounded-[2] bg-theme-chart" />
                            </column>
                        @endforeach
                    </row>
                    <column class="absolute left-0 right-0 bottom-0 h-[1] bg-theme-outline" />
                    <native:lumexio-chart
                        ref="carts-lost-line"
                        type="line"
                        :labels="array_fill(0, count($weeks), '')"
                        :series="[['name' => 'Manque à gagner', 'data' => array_column($weeks, 'lost'), 'color' => '#D92D20', 'dashed' => true]]"
                        :unit="' '.Money::symbol()"
                        :axis="false"
                        :grid="false"
                        :zoom="false"
                        :legend="false"
                        :centered="true"
                        a11y-label="Manque à gagner par semaine"
                        class="absolute left-0 right-0 top-0 h-[130]"
                    />
                </column>
                <row class="w-full mt-[6] gap-2">
                    @foreach ($weeks as $week)
                        <text class="flex-1 text-center text-[11] text-theme-on-surface-variant">{{ $week['label'] }}</text>
                    @endforeach
                </row>
            </column>
        @endif

        <column ref="carts-recovery" class="w-full mt-2 rounded-[22] bg-theme-hero p-4">
            <text font="semibold" class="text-[13] text-white/75">Potentiel de récupération</text>
            <row class="mt-3 gap-[6]">
                @foreach (AbandonedCarts::RECOVERY_RATES as $index => $rate)
                    <pressable ref="carts-recovery-{{ $index }}" class="h-[32] px-[14] items-center justify-center rounded-full {{ $index === $recoveryIndex ? 'bg-theme-hero-figure' : 'bg-white/10' }}" @press="setRecovery({{ $index }})" a11y-label="{{ $rate }} % récupérés{{ $index === $recoveryIndex ? ', sélectionné' : '' }}">
                        <text font="semibold" class="text-[14] {{ $index === $recoveryIndex ? 'text-[#17170F]' : 'text-white' }}">{{ $rate }} %</text>
                    </pressable>
                @endforeach
            </row>
            <text ref="carts-recovery-amount" font="display" class="mt-[14] text-[40] leading-none tracking-tight text-theme-hero-figure" content-transition="numeric" animate-duration="450" animate-easing="ease-out">+{{ Money::format($summary['lost'] * $recoveryRate / 100, 0) }}</text>
            <text class="mt-2 text-[15] text-white/75">soit {{ $count(round($summary['abandoned'] * $recoveryRate / 100)) }} commandes récupérées sur la période</text>
        </column>

        @include('native.partials.section-header', ['title' => 'Actions recommandées'])
        <column ref="carts-actions" class="{{ $card }}">
            @foreach (AbandonedCarts::ACTIONS as $index => $action)
                @unless ($loop->first)
                    <column class="h-[1] ml-[52] bg-theme-outline" />
                @endunless
                <row class="w-full items-start gap-3 px-4 py-3">
                    <column class="h-[24] w-[24] items-center justify-center rounded-full bg-[#17170F]">
                        <text font="bold" class="text-[13] text-[#D4F25C]">{{ $index + 1 }}</text>
                    </column>
                    <text class="flex-1 text-[15] leading-[20px] text-theme-on-surface">{{ $action }}</text>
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
