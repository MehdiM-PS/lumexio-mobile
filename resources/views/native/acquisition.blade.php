@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Acquisition')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    // Channel colors are either fixed hex values or theme tokens (untracked/rest).
    $fill = fn (string $color) => str_starts_with($color, '#') ? "bg-[{$color}]" : "bg-theme-{$color}";
    $coverage = $data['coverage'] ?? [];
    $coverageRate = (float) ($coverage['rate'] ?? 0);
    $selected = $openChannel !== null ? $this->selectedChannel() : null;
    $missingConsent = collect($data['consent_signal_missing'] ?? [])->pluck('shop_name')->implode(', ');
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Ventes</text>

        @include('native.partials.sales-sections', ['active' => 'acquisition'])

        <text class="-mt-1 text-[13] text-theme-ink-muted">Canal de la dernière visite non directe avant chaque commande.</text>

        @if ($lastApiError)
            <row ref="acquisition-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @include('native.partials.segmented', [
            'ref' => 'acquisition-period',
            'options' => array_values(Acquisition::PERIODS),
            'selected' => $this->periodIndex(),
            'method' => 'setPeriod',
            'height' => 34,
        ])

        @if (filled($missingConsent))
            <column ref="acquisition-consent" class="w-full rounded-3xl bg-theme-warning-soft p-[14]">
                <text font="bold" class="text-[13] leading-[19px] text-theme-warning-fg">Aucune source d'acquisition reçue de {{ $missingConsent }}</text>
                <text class="text-[13] leading-[19px] text-theme-warning-fg">Lumexio n'enregistre la source d'une commande que si le visiteur a accepté les cookies publicitaires (Google Consent Mode v2). Activez Consent Mode v2 dans votre outil de cookies : les sources apparaîtront sur vos nouvelles commandes.</text>
            </column>
        @endif

        @if ($selected === null)
            <row ref="acquisition-coverage" class="{{ $card }} px-4 py-[14] items-center gap-3">
                <native:lumexio-chart
                    type="donut"
                    :labels="['Suivies', 'Non suivies']"
                    :series="[['data' => [$coverageRate, max(0, 100 - $coverageRate)]]]"
                    :palette="['theme:primary', 'theme:surface-variant']"
                    :legend="false"
                    :inner-radius="0.72"
                    total-label=""
                    center-text="{{ number_format($coverageRate, 0, ',', ' ') }} %"
                    a11y-label="{{ number_format($coverageRate, 0, ',', ' ') }} % des commandes suivies"
                    class="h-[64] w-[64]"
                />
                <column class="flex-1">
                    <text font="bold" class="text-[13] leading-[18px] text-theme-on-surface">{{ number_format($coverageRate, 0, ',', ' ') }} % des commandes suivies</text>
                    <text class="text-[13] leading-[18px] text-theme-ink-muted">sur la période ({{ number_format((int) ($coverage['tracked_orders'] ?? 0), 0, ',', ' ') }} sur {{ number_format((int) ($coverage['total_orders'] ?? 0), 0, ',', ' ') }}). Seules les commandes de visiteurs ayant accepté les cookies publicitaires portent une source.</text>
                </column>
            </row>

            @if ($this->weeks() !== [])
                <column ref="acquisition-weeks" class="{{ $card }} p-4">
                    <text font="semibold" class="text-base text-theme-on-surface">CA par canal</text>
                    <row class="w-full h-[120] mt-[14] items-end gap-2" a11y-label="CA par canal et par semaine, barres empilées">
                        @foreach ($this->weeks() as $week)
                            <column class="flex-1 h-[{{ $week['height'] }}] gap-[1] justify-end">
                                @foreach ($week['parts'] as $part)
                                    @if ($part['height'] > 0)
                                        <column class="w-full h-[{{ $part['height'] }}] rounded-[2] {{ $fill($part['color']) }}" />
                                    @endif
                                @endforeach
                            </column>
                        @endforeach
                    </row>
                    <column class="w-full h-[1] bg-theme-outline" />
                    <row class="w-full mt-[6] gap-2">
                        @foreach ($this->weeks() as $week)
                            <text class="flex-1 text-center text-[11] text-theme-on-surface-variant">{{ $week['label'] }}</text>
                        @endforeach
                    </row>
                </column>
            @endif

            <column class="w-full">
                <text font="semibold" class="mb-[10] text-base text-theme-on-surface">Canaux</text>
                <column ref="acquisition-channels" class="{{ $card }}">
                    @forelse ($this->channelRows() as $channel)
                        <pressable ref="acquisition-channel-{{ $channel['key'] ?: 'untracked' }}" class="w-full px-[14] py-3" @press="openChannelDetail('{{ $channel['key'] }}')">
                            <row class="w-full items-center gap-[10]">
                                <column class="h-[10] w-[10] rounded-[3] {{ $fill($channel['color']) }}" />
                                <text font="semibold" class="flex-1 text-sm text-theme-on-surface">{{ $channel['label'] }}</text>
                                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="text-sm text-theme-on-surface">{{ $channel['revenue'] }}</text>
                                <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="14" class="text-theme-on-surface-variant" />
                            </row>
                            <row class="w-full mt-[7] pl-5 items-center gap-[10]">
                                <row class="flex-1 h-[5] rounded-full bg-theme-surface-variant">
                                    @include('native.partials.bar-fill', ['percent' => $channel['bar'], 'class' => 'h-full rounded-full '.($fill($channel['color']))])
                                </row>
                                <text class="w-[112] text-right text-xs text-theme-on-surface-variant">{{ $channel['share'] }} · {{ $channel['orders'] }} cmd</text>
                            </row>
                        </pressable>
                        @unless ($loop->last)
                            <column class="w-full h-[1] bg-theme-outline" />
                        @endunless
                    @empty
                        <text class="p-4 text-sm text-theme-on-surface-variant">Aucune commande sur la période.</text>
                    @endforelse
                </column>
            </column>
        @else
            <column ref="acquisition-detail" class="w-full gap-[14]">
                <pressable ref="acquisition-back" class="self-start py-[6]" @press="closeChannel">
                    <row class="items-center gap-1">
                        <native:icon :ios="Ios::ChevronLeft" :android="AndroidOutlined::ChevronLeft" :size="18" class="text-theme-primary-fg" />
                        <text font="semibold" class="text-sm text-theme-primary-fg">Tous les canaux</text>
                    </row>
                </pressable>
                <row class="items-center gap-[10]">
                    <column class="h-[14] w-[14] rounded-[4] {{ $fill($selected['color']) }}" />
                    <text font="display" class="text-[22] text-theme-on-surface">{{ $selected['label'] }}</text>
                </row>
                @foreach (array_chunk($selected['kpis'], 3) as $kpiRow)
                    <row class="w-full gap-2">
                        @foreach ($kpiRow as $kpi)
                            <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm px-3 py-[10]">
                                <text class="text-[11] text-theme-on-surface-variant">{{ $kpi['label'] }}</text>
                                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="mt-[3] text-[15] text-theme-on-surface" :max-lines="1">{{ $kpi['value'] }}</text>
                            </column>
                        @endforeach
                    </row>
                @endforeach
                @if ($selected['isMeta'])
                    <row class="w-full items-start gap-[10] rounded-xl bg-theme-info-soft p-3">
                        <native:icon :ios="Ios::InfoCircle" :android="AndroidOutlined::Info" :size="16" class="text-theme-info-fg" />
                        <text class="flex-1 text-xs leading-[17px] text-theme-info-fg">Meta Ads n'est identifié que si vos publicités portent des UTM (utm_source=facebook, utm_medium=paid). Sans UTM, le trafic Facebook/Instagram est classé en social organique.</text>
                    </row>
                @endif
                @if ($selected['rows'] !== [])
                    <column class="{{ $card }} px-4 pt-[14] pb-[6]">
                        <text font="semibold" class="text-[15] text-theme-on-surface">{{ $selected['dimension'] }}</text>
                        @foreach ($selected['rows'] as $row)
                            <column class="w-full py-[10]">
                                <row class="w-full justify-between gap-2">
                                    <text font="semibold" class="flex-1 text-sm text-theme-on-surface" :max-lines="1">{{ $row['name'] }}</text>
                                    <text font="bold" class="text-sm text-theme-on-surface">{{ $row['revenue'] }}</text>
                                </row>
                                <text class="mt-[2] text-xs text-theme-on-surface-variant">{{ $row['meta'] }}</text>
                            </column>
                            @unless ($loop->last)
                                <column class="w-full h-[1] bg-theme-outline" />
                            @endunless
                        @endforeach
                    </column>
                @endif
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
