@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Customers')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    $current = $this->currentSegment();
    $quietVips = $this->quietVips();
    $trendDelta = $this->churnTrendDelta();
    $trendValues = $churn['trend']['values'] ?? [];
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Ventes'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.sales-sections', ['active' => 'customers'])

        @if ($lastApiError && ! $locked)
            <row ref="customers-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                        <text font="semibold" class="text-[13] text-theme-on-surface-variant" :max-lines="1">{{ $kpi['label'] }}</text>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpi['value'] }}</text>
                        <text class="mt-[2] text-[13] leading-[17px] text-theme-on-surface-variant">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        @if ($locked)
            <row ref="customers-locked" class="w-full items-center gap-3 rounded-[22] bg-theme-surface p-4">
                <column class="h-[30] w-[30] items-center justify-center rounded-[8] bg-[#17170F]">
                    <native:icon :ios="Ios::LockFill" :android="AndroidOutlined::Lock" :size="15" class="text-[#D4F25C]" />
                </column>
                <text class="flex-1 text-[15] leading-[20px] text-theme-on-surface">La segmentation RFM et la prédiction d’attrition sont incluses dans le plan Pro.</text>
            </row>
        @endif

        @if ($this->segmentCards() !== [])
            <column class="w-full">
                @include('native.partials.section-header', ['title' => 'Segments', 'note' => 'Touchez un segment'])
                <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-2">
                    <row class="gap-[10] pt-[2] pb-2">
                        @foreach ($this->segmentCards() as $segment)
                            @php $isSelected = $segment['key'] === $selectedSegment; @endphp
                            <pressable ref="customers-segment-{{ $segment['key'] }}" class="w-[120] p-[14] rounded-[20] {{ $isSelected ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="selectSegment('{{ $segment['key'] }}')" a11y-label="{{ $segment['label'] }}, {{ $segment['count'] }} clients">
                                <row class="items-center gap-[6]">
                                    <column class="h-[10] w-[10] rounded-[3] bg-[{{ $segment['color'] }}]" />
                                    <text font="semibold" class="text-[13] {{ $isSelected ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $segment['label'] }}</text>
                                </row>
                                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-2 text-[24] tracking-tight {{ $isSelected ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $segment['count'] }}</text>
                                <text class="text-[12] {{ $isSelected ? 'text-theme-surface/75' : 'text-theme-on-surface-variant' }}">{{ $segment['percent'] }} des clients</text>
                            </pressable>
                        @endforeach
                    </row>
                </scroll-view>

                @if ($current)
                    <column ref="customers-segment-detail" class="w-full mt-2 rounded-[22] bg-theme-surface">
                        <column class="w-full p-4">
                            <row class="w-full items-center justify-between gap-2">
                                <row class="flex-1 items-center gap-2">
                                    <column class="h-[10] w-[10] rounded-full bg-[{{ $current['color'] }}]" />
                                    <text font="display" class="text-[20] tracking-tight text-theme-on-surface">{{ $current['label'] }}</text>
                                </row>
                                <text class="text-[13] text-theme-on-surface-variant">{{ $current['count'] }} clients</text>
                            </row>
                            <text class="mt-1 text-[15] leading-[20px] text-theme-ink-muted">{{ $current['description'] }}</text>
                            @foreach (array_chunk($current['metrics'], 2) as $metricRow)
                                <row class="w-full mt-2 gap-2">
                                    @foreach ($metricRow as $metric)
                                        <column class="flex-1 rounded-[14] bg-theme-surface-variant p-3">
                                            <text class="text-[12] text-theme-on-surface-variant">{{ $metric['label'] }}</text>
                                            <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-on-surface">{{ $metric['value'] }}</text>
                                        </column>
                                    @endforeach
                                </row>
                            @endforeach
                            <text font="semibold" class="mt-4 text-[13] text-theme-on-surface-variant">Plan d'action rétention</text>
                            <column class="w-full mt-2 gap-2">
                                @foreach ($current['steps'] as $step)
                                    <row class="w-full items-start gap-[10]">
                                        <column class="w-[84] items-center rounded-full py-[3] bg-theme-{{ $step['soft'] }}">
                                            <text font="bold" class="text-[12] text-theme-{{ $step['fg'] }}">{{ $step['when'] }}</text>
                                        </column>
                                        <text class="flex-1 text-[15] leading-[20px] text-theme-on-surface">{{ $step['what'] }}</text>
                                    </row>
                                @endforeach
                            </column>
                            <row class="w-full mt-[14] flex-wrap items-center gap-[6]">
                                <text class="text-[13] text-theme-on-surface-variant">Canaux :</text>
                                @foreach ($current['channels'] as $channel)
                                    <column class="rounded-full bg-theme-primary-soft px-2 py-[3]">
                                        <text font="semibold" class="text-[13] text-theme-primary-fg">{{ $channel }}</text>
                                    </column>
                                @endforeach
                            </row>
                            <text class="mt-2 text-[13] text-theme-on-surface-variant">Fréquence : {{ $current['frequency'] }}</text>
                        </column>
                    </column>
                @endif
            </column>
        @endif

        @if (! $locked)
            @include('native.partials.section-header', ['title' => 'Alertes clients VIP', 'note' => 'sans commande depuis'])
            <native:button-group ref="customers-vip-days" class="w-full" :options="array_map(fn ($days) => $days.' j', Customers::VIP_DAYS)" :value="$vipDaysIndex" @change="setVipDays" a11y-label="VIP sans commande depuis" />
            <column ref="customers-vip-alerts" class="{{ $card }}">
                @forelse ($quietVips as $vip)
                    @unless ($loop->first)
                        <column class="h-[1] ml-[66] bg-theme-outline" />
                    @endunless
                    <row class="w-full items-center gap-3 px-4 py-[11]">
                        <column class="h-[38] w-[38] items-center justify-center rounded-full bg-theme-primary-tint">
                            <text font="bold" class="text-[13] text-theme-primary-fg">{{ $vip['initials'] }}</text>
                        </column>
                        <column class="flex-1 gap-0">
                            <text font="medium" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $vip['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant">Dernière commande {{ $vip['last'] }} · {{ $vip['spent'] }} TTC</text>
                        </column>
                        <text font="bold" class="text-[15] text-theme-warning-fg">{{ $vip['days'] }} j</text>
                    </row>
                @empty
                    <row ref="customers-vip-all-active" class="w-full items-center gap-3 p-4">
                        <native:icon :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="20" class="text-theme-success" />
                        <text class="flex-1 text-[15] leading-[20px] text-theme-on-surface">Tous vos clients VIP sont actifs ! Aucun VIP n'a dépassé {{ Customers::VIP_DAYS[$vipDaysIndex] }} jours sans commande.</text>
                    </row>
                @endforelse
            </column>
        @endif

        @if ($churn !== null)
            @include('native.partials.section-header', ['title' => 'Attrition clients'])
            <column ref="customers-churn" class="{{ $card }} p-4">
                <row class="w-full items-start justify-between gap-3">
                    <column class="flex-1">
                        <row class="items-end gap-2">
                            <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[26] text-theme-on-surface">{{ $this->averageChurn() ?? '—' }} %</text>
                            @if ($trendDelta !== null)
                                <text font="bold" class="pb-1 text-[13] {{ $trendDelta <= 0 ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $trendDelta <= 0 ? '−' : '+' }}{{ number_format(abs($trendDelta), 1, ',', ' ') }} pt</text>
                            @endif
                        </row>
                        <text class="text-[13] text-theme-on-surface-variant">churn moyen · {{ number_format((int) ($churn['summary']['total'] ?? 0), 0, ',', ' ') }} clients</text>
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
                        <pressable ref="customers-risk-{{ $key }}" class="h-[32] px-3 items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface-variant' }}" @press="setRisk('{{ $key }}')" a11y-label="{{ $risk['label'] }}{{ $isActive ? ', sélectionné' : '' }}">
                            <row class="items-center gap-[5]">
                                <column class="h-[7] w-[7] rounded-full bg-theme-{{ $risk['dot'] }}" />
                                <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[13] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $risk['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
                @include('native.partials.loading-bar', ['busy' => $loadingChurn, 'ref' => 'customers-churn-loading', 'class' => 'mt-[6]'])
                <column class="w-full {{ $loadingChurn ? 'opacity-50' : '' }}">
                    @forelse ($this->churnRows() as $row)
                        @php $tone = Customers::RISKS[$row['risk']]; @endphp
                        <column class="w-full py-[11]">
                            <row class="w-full items-center gap-[10]">
                                <column class="flex-1 gap-0">
                                    <text font="medium" class="text-[16] text-theme-on-surface">{{ $row['name'] }}</text>
                                    <text class="text-[13] text-theme-on-surface-variant">{{ $row['meta'] }}</text>
                                </column>
                                <text font="bold" class="text-[15] text-theme-{{ $tone['fg'] }}">{{ $row['percent'] }} %</text>
                            </row>
                            <row class="w-full h-[4] mt-[7] rounded-full bg-theme-surface-variant">
                                @include('native.partials.bar-fill', ['percent' => $row['percent'], 'class' => 'h-full rounded-full bg-theme-'.($tone['dot'])])
                            </row>
                        </column>
                        @unless ($loop->last)
                            <column class="w-full h-[1] bg-theme-outline" />
                        @endunless
                    @empty
                        <text class="py-3 text-[15] text-theme-on-surface-variant">Aucun client pour ce niveau de risque.</text>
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
