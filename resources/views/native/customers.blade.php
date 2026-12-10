@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Customers')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $current = $this->currentSegment();
    $quietVips = $this->quietVips();
    $trendDelta = $this->churnTrendDelta();
    $trendValues = $churn['trend']['values'] ?? [];
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Ventes</text>

        @include('native.partials.sales-sections', ['active' => 'customers'])

        @if ($lastApiError && ! $locked)
            <row ref="customers-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                        <text font="medium" class="text-xs uppercase tracking-wide text-theme-on-surface-variant">{{ $kpi['label'] }}</text>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[22] tracking-tight text-theme-on-surface">{{ $kpi['value'] }}</text>
                        <text class="mt-1 text-xs leading-[16px] text-theme-on-surface-variant">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if ($locked)
            <row ref="customers-locked" class="w-full items-center gap-3 rounded-3xl bg-theme-primary-soft p-4">
                <native:icon :ios="Ios::LockCircle" :android="AndroidOutlined::Lock" :size="18" class="text-theme-primary-fg" />
                <text font="medium" class="flex-1 text-[13] leading-[19px] text-theme-primary-fg">La segmentation RFM et la prédiction d’attrition sont incluses dans le plan Pro.</text>
            </row>
        @endif

        @if ($this->segmentCards() !== [])
            <column class="w-full">
                <row class="w-full mb-[10] items-end justify-between">
                    <text font="semibold" class="text-[17] text-theme-on-surface">Segments</text>
                    <text class="text-xs text-theme-on-surface-variant">Touchez un segment</text>
                </row>
                <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
                    <row class="gap-[10] pt-[2] pb-2">
                        @foreach ($this->segmentCards() as $segment)
                            @php $isSelected = $segment['key'] === $selectedSegment; @endphp
                            <pressable ref="customers-segment-{{ $segment['key'] }}" class="w-[116] p-3 rounded-3xl bg-theme-surface {{ $isSelected ? 'border-['.$segment['color'].']' : 'border-theme-card-line shadow-sm' }} border-[1.5]" @press="selectSegment('{{ $segment['key'] }}')" a11y-label="{{ $segment['label'] }}, {{ $segment['count'] }} clients">
                                <row class="items-center gap-[6]">
                                    <column class="h-[10] w-[10] rounded-[3] bg-[{{ $segment['color'] }}]" />
                                    <text font="semibold" class="text-[13] text-theme-on-surface">{{ $segment['label'] }}</text>
                                </row>
                                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-2 text-[22] text-theme-on-surface">{{ $segment['count'] }}</text>
                                <text class="text-[11] text-theme-on-surface-variant">{{ $segment['percent'] }} des clients</text>
                            </pressable>
                        @endforeach
                    </row>
                </scroll-view>

                @if ($current)
                    <column ref="customers-segment-detail" class="w-full mt-[6] rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm">
                        <column class="w-full h-[4] rounded-full bg-[{{ $current['color'] }}]" />
                        <column class="w-full p-4">
                            <row class="w-full items-center justify-between gap-2">
                                <text font="bold" class="text-lg text-theme-on-surface">{{ $current['label'] }}</text>
                                <text font="semibold" class="text-xs text-theme-on-surface-variant">{{ $current['count'] }} clients</text>
                            </row>
                            <text class="mt-1 text-[13] leading-[19px] text-theme-ink-muted">{{ $current['description'] }}</text>
                            @foreach (array_chunk($current['metrics'], 2) as $metricRow)
                                <row class="w-full mt-2 gap-2">
                                    @foreach ($metricRow as $metric)
                                        <column class="flex-1 rounded-[10] bg-theme-surface-variant p-[10]">
                                            <text class="text-[11] text-theme-on-surface-variant">{{ $metric['label'] }}</text>
                                            <text font="bold" class="mt-[2] text-[15] text-theme-on-surface">{{ $metric['value'] }}</text>
                                        </column>
                                    @endforeach
                                </row>
                            @endforeach
                            <text font="semibold" class="mt-[14] text-[11] uppercase tracking-wider text-theme-on-surface-variant">Plan d'action rétention</text>
                            <column class="w-full mt-2 gap-2">
                                @foreach ($current['steps'] as $step)
                                    <row class="w-full items-start gap-[10]">
                                        <column class="w-[82] items-center rounded-md py-[3] bg-theme-{{ $step['soft'] }}">
                                            <text font="bold" class="text-[11] text-theme-{{ $step['fg'] }}">{{ $step['when'] }}</text>
                                        </column>
                                        <text class="flex-1 text-[13] leading-[18px] text-theme-on-surface">{{ $step['what'] }}</text>
                                    </row>
                                @endforeach
                            </column>
                            <row class="w-full mt-[14] flex-wrap items-center gap-[6]">
                                <text class="text-xs text-theme-on-surface-variant">Canaux :</text>
                                @foreach ($current['channels'] as $channel)
                                    <column class="rounded-full bg-theme-primary-soft px-2 py-[3]">
                                        <text font="semibold" class="text-xs text-theme-primary-fg">{{ $channel }}</text>
                                    </column>
                                @endforeach
                            </row>
                            <text class="mt-2 text-xs text-theme-on-surface-variant">Fréquence : {{ $current['frequency'] }}</text>
                        </column>
                    </column>
                @endif
            </column>
        @endif

        @if (! $locked)
            <column ref="customers-vip-alerts" class="{{ $card }} p-4">
                <row class="items-center gap-[10]">
                    <column class="h-[34] w-[34] items-center justify-center rounded-[10] bg-theme-warning-soft">
                        <native:icon :ios="Ios::ExclamationmarkTriangle" :android="AndroidOutlined::Warning" :size="18" class="text-theme-warning-fg" />
                    </column>
                    <column class="gap-0">
                        <text font="semibold" class="text-base text-theme-on-surface">Alertes clients VIP</text>
                        <text class="text-xs text-theme-on-surface-variant">VIP sans commande depuis…</text>
                    </column>
                </row>
                <column class="w-full mt-3">
                    @include('native.partials.segmented', [
                        'ref' => 'customers-vip-days',
                        'options' => array_map(fn ($days) => $days.' j', Customers::VIP_DAYS),
                        'selected' => $vipDaysIndex,
                        'method' => 'setVipDays',
                        'height' => 32,
                    ])
                </column>
                @forelse ($quietVips as $vip)
                    <row class="w-full items-center gap-3 py-[11]">
                        <column class="h-[38] w-[38] items-center justify-center rounded-full bg-theme-primary-tint">
                            <text font="bold" class="text-[13] text-theme-primary-fg">{{ $vip['initials'] }}</text>
                        </column>
                        <column class="flex-1 gap-0">
                            <text font="semibold" class="text-sm text-theme-on-surface">{{ $vip['name'] }}</text>
                            <text class="text-xs text-theme-on-surface-variant">Dernière commande {{ $vip['last'] }} · {{ $vip['spent'] }} TTC</text>
                        </column>
                        <text font="bold" class="text-[13] text-theme-warning-fg">{{ $vip['days'] }} j</text>
                    </row>
                    @unless ($loop->last)
                        <column class="w-full h-[1] bg-theme-outline" />
                    @endunless
                @empty
                    <row ref="customers-vip-all-active" class="w-full mt-3 items-center gap-[10] rounded-xl bg-theme-success-soft p-3">
                        <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="18" class="text-theme-success-fg" />
                        <text font="semibold" class="flex-1 text-[13] text-theme-success-fg">Tous vos clients VIP sont actifs ! Aucun VIP n'a dépassé {{ Customers::VIP_DAYS[$vipDaysIndex] }} jours sans commande.</text>
                    </row>
                @endforelse
            </column>
        @endif

        @if ($churn !== null)
            <column ref="customers-churn" class="{{ $card }} p-4">
                <row class="w-full items-start justify-between gap-3">
                    <column class="flex-1">
                        <text font="semibold" class="text-base text-theme-on-surface">Attrition clients</text>
                        <row class="mt-[6] items-end gap-2">
                            <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[26] text-theme-on-surface">{{ $this->averageChurn() ?? '—' }} %</text>
                            @if ($trendDelta !== null)
                                <text font="semibold" class="text-xs {{ $trendDelta <= 0 ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $trendDelta <= 0 ? '−' : '+' }}{{ number_format(abs($trendDelta), 1, ',', ' ') }} pt</text>
                            @endif
                        </row>
                        <text class="text-xs text-theme-on-surface-variant">churn moyen · {{ number_format((int) ($churn['summary']['total'] ?? 0), 0, ',', ' ') }} clients</text>
                    </column>
                    @if (count($trendValues) > 1)
                        <native:lumexio-chart
                            ref="customers-churn-trend"
                            type="line"
                            :labels="array_fill(0, count($trendValues), '')"
                            :series="[['name' => 'Churn moyen', 'data' => $trendValues, 'color' => ($trendDelta ?? 0) <= 0 ? '#059669' : '#D92D20']]"
                            unit=" %"
                            :decimals="1"
                            :axis="false"
                            :grid="false"
                            :zoom="false"
                            :legend="false"
                            a11y-label="Évolution du churn moyen"
                            class="h-[52] w-[110]"
                        />
                    @endif
                </row>
                <row class="w-full mt-[14] flex-wrap gap-[6]">
                    @foreach (Customers::RISKS as $key => $risk)
                        @php $isActive = $key === $this->risk; @endphp
                        <pressable ref="customers-risk-{{ $key }}" class="h-[30] px-[10] items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setRisk('{{ $key }}')">
                            <row class="items-center gap-[5]">
                                <column class="h-[6] w-[6] rounded-full bg-theme-{{ $risk['dot'] }}" />
                                <text font="semibold" class="text-xs {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $risk['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
                <column class="w-full mt-[6]">
                    @forelse ($this->churnRows() as $row)
                        @php $tone = Customers::RISKS[$row['risk']]; @endphp
                        <column class="w-full py-[11]">
                            <row class="w-full items-center gap-[10]">
                                <column class="flex-1 gap-0">
                                    <text font="semibold" class="text-sm text-theme-on-surface">{{ $row['name'] }}</text>
                                    <text class="text-xs text-theme-on-surface-variant">{{ $row['meta'] }}</text>
                                </column>
                                <text font="bold" class="text-sm text-theme-{{ $tone['fg'] }}">{{ $row['percent'] }} %</text>
                            </row>
                            <row class="w-full h-[4] mt-[7] rounded-full bg-theme-surface-variant">
                                @include('native.partials.bar-fill', ['percent' => $row['percent'], 'class' => 'h-full rounded-full bg-theme-'.($tone['dot'])])
                            </row>
                        </column>
                        @unless ($loop->last)
                            <column class="w-full h-[1] bg-theme-outline" />
                        @endunless
                    @empty
                        <text class="py-3 text-sm text-theme-on-surface-variant">Aucun client pour ce niveau de risque.</text>
                    @endforelse
                </column>
            </column>
        @endif

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
