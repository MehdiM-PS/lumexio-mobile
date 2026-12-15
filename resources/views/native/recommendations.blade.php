@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Recommendations')
@php
    $cardFrame = 'w-full rounded-[22] bg-theme-surface';
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Recommandations'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">Classées par priorité par l’IA. Traitez-les ou écartez-les pour garder la liste à jour.</text>

        @if ($lastApiError)
            <row ref="recommendations-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-3">
            <column class="flex-1 rounded-[20] bg-theme-hero p-[14]">
                <text font="semibold" class="text-[13] text-white/75">Actives</text>
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" ref="recommendations-active-count" font="display" class="mt-[6] text-[28] tracking-tight text-theme-hero-figure">{{ count($open) }}</text>
            </column>
            <pressable ref="recommendations-urgent-only" class="flex-1 rounded-[20] bg-[#FF6B4A] p-[14]" @press="showUrgentOnly" a11y-label="Urgentes : {{ $this->urgentCount() }}, afficher uniquement">
                <row class="w-full items-center justify-between">
                    <text font="semibold" class="text-[13] text-[#17170F]">Urgentes</text>
                    <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="12" class="text-[#17170F]" />
                </row>
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[28] tracking-tight text-[#17170F]">{{ $this->urgentCount() }}</text>
            </pressable>
        </row>

        <native:button-group ref="recommendations-view" class="w-full" :options="$this->viewLabels()" :value="$viewIndex" @change="setView" a11y-label="Recommandations affichées" />

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'recommendations-loading', 'class' => '-mt-[7] -mb-[8]'])

        @if ($viewIndex === 0)
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full">
                <row class="gap-2">
                    @foreach (Recommendations::PRIORITIES as $key => $priority)
                        @php $isActive = $key === $priorityFilter; @endphp
                        <pressable ref="recommendations-priority-{{ $key }}" class="h-[34] px-[14] items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setPriorityFilter('{{ $key }}')" a11y-label="{{ $priority['label'] }}{{ $isActive ? ', sélectionné' : '' }}">
                            <row class="items-center gap-[6]">
                                <column class="h-[7] w-[7] rounded-full bg-theme-{{ $priority['dot'] }}" />
                                <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $priority['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>

            <column class="w-full gap-3">
                @forelse ($this->openCards() as $card)
                    <column ref="recommendation-{{ $card['id'] }}" class="{{ $cardFrame }}">
                        <column class="w-full p-4">
                            <row class="w-full flex-wrap items-center gap-[6]">
                                <row class="items-center gap-[5] rounded-full bg-theme-{{ $card['priority']['soft'] }} px-2 py-[3]">
                                    <column class="h-[6] w-[6] rounded-full bg-theme-{{ $card['priority']['dot'] }}" />
                                    <text font="semibold" class="text-[12] text-theme-{{ $card['priority']['fg'] }}">{{ $card['priority']['label'] }}</text>
                                </row>
                                <column class="rounded-full bg-theme-surface-variant px-2 py-[3]">
                                    <text font="semibold" class="text-[12] text-theme-ink-muted">{{ $card['type'] }}</text>
                                </column>
                                @if ($card['new'])
                                    <row ref="recommendation-{{ $card['id'] }}-freshness" class="items-center gap-1">
                                        <column class="h-[6] w-[6] rounded-full bg-theme-primary" />
                                        <text font="semibold" class="text-[12] text-theme-primary-fg">Nouveau</text>
                                    </row>
                                @elseif ($card['freshness'])
                                    <text ref="recommendation-{{ $card['id'] }}-freshness" class="text-[12] text-theme-on-surface-variant">{{ $card['freshness'] }}</text>
                                @endif
                            </row>
                            <text font="display" class="mt-[10] text-[19] leading-[24px] tracking-tight text-theme-on-surface">{{ $card['title'] }}</text>
                            @if ($card['reference'])
                                <row class="mt-1 items-center gap-1">
                                    <text class="text-[13] text-theme-on-surface-variant">Réf :</text>
                                    <text class="font-mono text-[13] text-theme-on-surface-variant">{{ $card['reference'] }}</text>
                                </row>
                            @endif
                            <text class="mt-2 text-[15] leading-[21px] text-theme-ink-muted">{{ $card['description'] }}</text>
                            @if ($card['fields'] !== [])
                                <column class="w-full mt-3 gap-2">
                                    @foreach (array_chunk($card['fields'], 2) as $fieldRow)
                                        <row class="w-full gap-2">
                                            @foreach ($fieldRow as $field)
                                                <column class="flex-1 rounded-[14] bg-theme-surface-variant p-3">
                                                    <text class="text-[12] text-theme-on-surface-variant">{{ $field['label'] }}</text>
                                                    <text font="display" class="mt-[2] text-[16] tracking-tight text-theme-on-surface">{{ $field['value'] }}</text>
                                                </column>
                                            @endforeach
                                            @if (count($fieldRow) === 1)
                                                <column class="flex-1" />
                                            @endif
                                        </row>
                                    @endforeach
                                </column>
                            @endif
                            @if ($card['actions'] !== [])
                                <column class="w-full mt-3 rounded-[14] bg-theme-primary-soft p-3">
                                    <text font="semibold" class="text-[13] text-theme-primary-fg">{{ count($card['actions']) > 1 ? 'Actions recommandées' : 'Action recommandée' }}</text>
                                    @foreach ($card['actions'] as $action)
                                        <row class="w-full mt-2 items-start gap-2">
                                            <native:icon :ios="Ios::BoltFill" :android="AndroidOutlined::Bolt" :size="13" class="mt-[3] text-theme-primary-fg" />
                                            <text class="flex-1 text-[15] leading-[20px] text-theme-on-surface">{{ $action }}</text>
                                        </row>
                                    @endforeach
                                </column>
                            @endif
                            @if ($this->canEdit())
                            <row class="w-full mt-[14] gap-2">
                                <pressable ref="recommendation-{{ $card['id'] }}-reject" class="flex-1 h-[44] items-center justify-center rounded-full bg-theme-surface-variant" @press="reject({{ $card['id'] }})">
                                    <row class="items-center gap-[6]">
                                        <native:icon :ios="Ios::Xmark" :android="AndroidOutlined::Close" :size="14" class="text-theme-on-surface" />
                                        <text font="semibold" class="text-[15] text-theme-on-surface">Pas intéressé</text>
                                    </row>
                                </pressable>
                                <pressable ref="recommendation-{{ $card['id'] }}-done" class="flex-1 h-[44] items-center justify-center rounded-full bg-theme-primary" @press="markDone({{ $card['id'] }})">
                                    @if ($acting && $actingId === $card['id'])
                                        <activity-indicator size="small" :color="theme('on-primary')" />
                                    @else
                                        <row class="items-center gap-[6]">
                                            <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="14" class="text-theme-on-primary" />
                                            <text font="semibold" class="text-[15] text-theme-on-primary">Effectuée</text>
                                        </row>
                                    @endif
                                </pressable>
                            </row>
                            @endif
                        </column>
                    </column>
                @empty
                    <column ref="recommendations-empty" class="w-full items-center rounded-[22] bg-theme-surface px-5 py-10">
                        <text font="semibold" class="text-center text-[17] text-theme-on-surface">Aucune recommandation ne correspond à ces filtres</text>
                        <text class="mt-[6] text-center text-[15] text-theme-on-surface-variant">Modifiez ou réinitialisez les filtres pour voir les autres recommandations.</text>
                    </column>
                @endforelse
            </column>
        @else
            <text font="semibold" class="px-1 text-[13] text-theme-on-surface-variant">{{ $viewIndex === 1 ? 'Effectuées · suivi de l’évolution' : 'Rejetées · ne seront plus proposées' }}</text>
            <column class="w-full rounded-[22] bg-theme-surface">
                @forelse ($this->closedCards() as $card)
                    @php
                        $soft = ['success' => 'success-soft', 'info' => 'info-soft', 'warning' => 'warning-soft', 'muted' => 'surface-variant'][$card['tone']];
                        $fg = ['success' => 'success-fg', 'info' => 'info-fg', 'warning' => 'warning-fg', 'muted' => 'on-surface-variant'][$card['tone']];
                    @endphp
                    @unless ($loop->first)
                        <column class="h-[1] ml-[60] bg-theme-outline" />
                    @endunless
                    <row ref="recommendation-closed-{{ $card['id'] }}" class="w-full items-center gap-3 px-4 py-3">
                        <column class="h-[32] w-[32] items-center justify-center rounded-full bg-theme-{{ $soft }}">
                            <native:icon :ios="$card['method'] === 'reopen' ? Ios::Checkmark : Ios::Xmark" :android="$card['method'] === 'reopen' ? AndroidOutlined::Check : AndroidOutlined::Close" :size="14" class="text-theme-{{ $fg }}" />
                        </column>
                        <column class="flex-1 gap-[2]">
                            <text class="text-[16] leading-[21px] text-theme-on-surface">{{ $card['title'] }}</text>
                            <text ref="recommendation-closed-{{ $card['id'] }}-status" class="text-[13] text-theme-{{ $fg }}">{{ $card['status'] }}</text>
                        </column>
                        @if ($this->canEdit())
                        <pressable ref="recommendation-closed-{{ $card['id'] }}-undo" class="h-[30] px-3 items-center justify-center rounded-full bg-theme-surface-variant" @press="{{ $card['method'] }}({{ $card['id'] }})">
                            @if ($acting && $actingId === $card['id'])
                                <activity-indicator size="small" />
                            @else
                                <text font="semibold" class="text-[14] text-theme-primary-fg">{{ $card['undo'] }}</text>
                            @endif
                        </pressable>
                        @endif
                    </row>
                @empty
                    <text class="p-6 text-center text-[15] text-theme-on-surface-variant">Rien ici pour le moment.</text>
                @endforelse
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
