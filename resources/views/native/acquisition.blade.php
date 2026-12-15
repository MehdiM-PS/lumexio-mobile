@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Acquisition')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    // Channel colors are either fixed hex values or theme tokens (untracked/rest).
    $fill = fn (string $color) => str_starts_with($color, '#') ? "bg-[{$color}]" : "bg-theme-{$color}";
    $coverage = $data['coverage'] ?? [];
    $coverageRate = (float) ($coverage['rate'] ?? 0);
    $selected = $openChannel !== null ? $this->selectedChannel() : null;
    $missingConsent = collect($data['consent_signal_missing'] ?? [])->pluck('shop_name')->implode(', ');
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Ventes'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.sales-sections', ['active' => 'acquisition'])

        <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">Canal de la dernière visite non directe avant chaque commande.</text>

        @if ($lastApiError)
            <row ref="acquisition-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <native:button-group ref="acquisition-period" class="w-full" :options="array_values(Acquisition::PERIODS)" :value="$this->periodIndex()" @change="setPeriod" a11y-label="Période" />

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'acquisition-loading', 'class' => '-mt-[7] -mb-[8]'])

        @if (filled($missingConsent))
            <column ref="acquisition-consent" class="w-full gap-1 rounded-[22] bg-theme-warning-soft p-4">
                <text font="semibold" class="text-[15] leading-[20px] text-theme-warning-fg">Aucune source d'acquisition reçue de {{ $missingConsent }}</text>
                <text class="text-[15] leading-[20px] text-theme-warning-fg">Lumexio n'enregistre la source d'une commande que si le visiteur a accepté les cookies publicitaires (Google Consent Mode v2). Activez Consent Mode v2 dans votre outil de cookies : les sources apparaîtront sur vos nouvelles commandes.</text>
            </column>
        @endif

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
                <text font="semibold" class="text-[15] leading-[20px] text-theme-on-surface">{{ number_format($coverageRate, 0, ',', ' ') }} % des commandes suivies</text>
                <text class="text-[13] leading-[18px] text-theme-on-surface-variant">sur la période ({{ number_format((int) ($coverage['tracked_orders'] ?? 0), 0, ',', ' ') }} sur {{ number_format((int) ($coverage['total_orders'] ?? 0), 0, ',', ' ') }}). Seules les commandes de visiteurs ayant accepté les cookies publicitaires portent une source.</text>
            </column>
        </row>

        @if ($this->weeks() !== [])
            @include('native.partials.section-header', ['title' => 'CA par canal'])
            <column ref="acquisition-weeks" class="{{ $card }} p-4">
                <row class="w-full h-[120] items-end gap-2" a11y-label="CA par canal et par semaine, barres empilées">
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
            @include('native.partials.section-header', ['title' => 'Canaux'])
            <column ref="acquisition-channels" class="{{ $card }} mt-2">
                @forelse ($this->channelRows() as $channel)
                    @unless ($loop->first)
                        <column class="h-[1] ml-[38] bg-theme-outline" />
                    @endunless
                    <pressable ref="acquisition-channel-{{ $channel['key'] ?: 'untracked' }}" class="w-full px-4 py-[11]" @press="openChannelDetail('{{ $channel['key'] }}')" a11y-label="{{ $channel['label'] }}, {{ $channel['revenue'] }}">
                        <row class="w-full items-center gap-[10]">
                            <column class="h-[10] w-[10] rounded-full {{ $fill($channel['color']) }}" />
                            <text font="medium" class="flex-1 text-[16] text-theme-on-surface">{{ $channel['label'] }}</text>
                            <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[16] tracking-tight text-theme-on-surface">{{ $channel['revenue'] }}</text>
                            <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                        </row>
                        <row class="w-full mt-[7] pl-5 items-center gap-[10]">
                            <row class="flex-1 h-[5] rounded-full bg-theme-surface-variant">
                                @include('native.partials.bar-fill', ['percent' => $channel['bar'], 'class' => 'h-full rounded-full '.($fill($channel['color']))])
                            </row>
                            <text class="w-[118] text-right text-[13] text-theme-on-surface-variant">{{ $channel['share'] }} · {{ $channel['orders'] }} cmd</text>
                        </row>
                    </pressable>
                @empty
                    <text class="p-4 text-[15] text-theme-on-surface-variant">Aucune commande sur la période.</text>
                @endforelse
            </column>
        </column>

        {{-- A channel opens as a sheet over the list, as a Maps place card does: the list
        stays put underneath and a swipe down or the close button brings it back. --}}
        <native:bottom-sheet ref="acquisition-detail-sheet" :visible="$selected !== null" detents="medium,large" :title="$selected['label'] ?? 'Canal'" close-label="Fermer" @dismiss="closeChannel">
            @if ($selected)
                <native:scroll-view class="w-full h-full">
                    <column ref="acquisition-detail" class="w-full px-4 pt-2 pb-8 gap-3">
                        @foreach (array_chunk($selected['kpis'], 3) as $kpiRow)
                            <row class="w-full gap-2">
                                @foreach ($kpiRow as $kpi)
                                    <column class="flex-1 rounded-[16] bg-theme-surface-variant p-3">
                                        <text class="text-[12] text-theme-on-surface-variant" :max-lines="1">{{ $kpi['label'] }}</text>
                                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[2] text-[17] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpi['value'] }}</text>
                                    </column>
                                @endforeach
                            </row>
                        @endforeach
                        @if ($selected['isMeta'])
                            <row class="w-full items-start gap-3 rounded-[16] bg-theme-info-soft p-3">
                                <native:icon :ios="Ios::InfoCircleFill" :android="AndroidOutlined::Info" :size="16" class="text-theme-info-fg" />
                                <text class="flex-1 text-[13] leading-[18px] text-theme-info-fg">Meta Ads n'est identifié que si vos publicités portent des UTM (utm_source=facebook, utm_medium=paid). Sans UTM, le trafic Facebook/Instagram est classé en social organique.</text>
                            </row>
                        @endif
                        @if ($loadingBreakdown)
                            <row ref="acquisition-breakdown-loading" class="w-full justify-center py-4">
                                <activity-indicator size="small" />
                            </row>
                        @endif
                        @if ($selected['rows'] !== [])
                            <text font="semibold" class="mt-2 px-1 text-[13] text-theme-on-surface-variant">{{ $selected['dimension'] }}</text>
                            <column class="w-full rounded-[22] bg-theme-surface-variant">
                                @foreach ($selected['rows'] as $row)
                                    @unless ($loop->first)
                                        <column class="h-[1] ml-4 bg-theme-outline" />
                                    @endunless
                                    <column class="w-full gap-[2] px-4 py-[11]">
                                        <row class="w-full justify-between gap-2">
                                            <text class="flex-1 text-[16] text-theme-on-surface" :max-lines="1">{{ $row['name'] }}</text>
                                            <text font="semibold" class="text-[16] text-theme-on-surface">{{ $row['revenue'] }}</text>
                                        </row>
                                        <text class="text-[13] text-theme-on-surface-variant">{{ $row['meta'] }}</text>
                                    </column>
                                @endforeach
                            </column>
                        @endif
                    </column>
                </native:scroll-view>
            @endif
        </native:bottom-sheet>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
