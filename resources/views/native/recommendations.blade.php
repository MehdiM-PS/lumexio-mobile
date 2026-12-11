@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\Recommendations')
@php
    $cardFrame = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <column class="w-full">
            <text font="semibold" class="text-xs uppercase tracking-widest text-theme-primary-fg">Actions</text>
            <row class="mt-1 items-end gap-[6]">
                <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Recommandations</text>
                <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-primary-fg">IA</text>
            </row>
            <text class="mt-[6] text-[13] leading-[19px] text-theme-ink-muted">Classées par priorité. Traitez-les ou écartez-les pour garder la liste à jour.</text>
        </column>

        @if ($lastApiError)
            <row ref="recommendations-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full gap-3">
            <column class="flex-1 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                <text font="medium" class="text-xs uppercase tracking-wide text-theme-on-surface-variant">Actives</text>
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" ref="recommendations-active-count" font="display" class="mt-[6] text-[26] text-theme-on-surface">{{ count($open) }}</text>
            </column>
            <pressable ref="recommendations-urgent-only" class="flex-1 rounded-3xl bg-theme-danger-soft p-[14]" @press="showUrgentOnly" a11y-label="Urgentes : {{ $this->urgentCount() }}, afficher uniquement">
                <text font="medium" class="text-xs uppercase tracking-wide text-theme-danger-fg">Urgentes</text>
                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[26] text-theme-danger-fg">{{ $this->urgentCount() }}</text>
                <text font="semibold" class="text-xs underline text-theme-danger-fg">afficher uniquement</text>
            </pressable>
        </row>

        @include('native.partials.segmented', [
            'ref' => 'recommendations-view',
            'options' => $this->viewLabels(),
            'selected' => $viewIndex,
            'method' => 'setView',
        ])

        @if ($viewIndex === 0)
            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full -mt-[2]">
                <row class="gap-2">
                    @foreach (Recommendations::PRIORITIES as $key => $priority)
                        @php $isActive = $key === $priorityFilter; @endphp
                        <pressable ref="recommendations-priority-{{ $key }}" class="h-[34] px-[14] items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setPriorityFilter('{{ $key }}')">
                            <row class="items-center gap-[6]">
                                <column class="h-[7] w-[7] rounded-full bg-theme-{{ $priority['dot'] }}" />
                                <text font="semibold" class="text-[13] {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $priority['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>

            <column class="w-full gap-3">
                @forelse ($this->openCards() as $card)
                    <column ref="recommendation-{{ $card['id'] }}" class="{{ $cardFrame }}">
                        <column class="w-full h-[3] rounded-full bg-theme-{{ $card['priority']['dot'] }}" />
                        <column class="w-full p-4">
                            <row class="w-full flex-wrap items-center gap-[6]">
                                <row class="items-center gap-[5] rounded-md bg-theme-{{ $card['priority']['soft'] }} px-2 py-[2]">
                                    <column class="h-[6] w-[6] rounded-full bg-theme-{{ $card['priority']['dot'] }}" />
                                    <text font="semibold" class="text-xs text-theme-{{ $card['priority']['fg'] }}">{{ $card['priority']['label'] }}</text>
                                </row>
                                <column class="rounded-full bg-theme-surface-variant px-2 py-[2]">
                                    <text font="semibold" class="text-xs text-theme-ink-muted">{{ $card['type'] }}</text>
                                </column>
                                @if ($card['new'])
                                    <row ref="recommendation-{{ $card['id'] }}-freshness" class="items-center gap-1">
                                        <column class="h-[6] w-[6] rounded-full bg-theme-primary" />
                                        <text font="semibold" class="text-xs text-theme-primary-fg">Nouveau</text>
                                    </row>
                                @elseif ($card['freshness'])
                                    <text ref="recommendation-{{ $card['id'] }}-freshness" class="text-xs text-theme-on-surface-variant">{{ $card['freshness'] }}</text>
                                @endif
                            </row>
                            <text font="semibold" class="mt-[10] text-base leading-[22px] text-theme-on-surface">{{ $card['title'] }}</text>
                            @if ($card['reference'])
                                <row class="mt-1 items-center gap-1">
                                    <text class="text-xs text-theme-on-surface-variant">Réf :</text>
                                    <text class="font-mono text-xs text-theme-on-surface-variant">{{ $card['reference'] }}</text>
                                </row>
                            @endif
                            <text class="mt-2 text-sm leading-[20px] text-theme-ink-muted">{{ $card['description'] }}</text>
                            @if ($card['fields'] !== [])
                                <column class="w-full mt-3 gap-2">
                                    @foreach (array_chunk($card['fields'], 2) as $fieldRow)
                                        <row class="w-full gap-2">
                                            @foreach ($fieldRow as $field)
                                                <column class="flex-1 rounded-[10] bg-theme-surface-variant p-[10]">
                                                    <text class="text-[11] text-theme-on-surface-variant">{{ $field['label'] }}</text>
                                                    <text font="bold" class="mt-[2] text-[15] text-theme-on-surface">{{ $field['value'] }}</text>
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
                                <column class="w-full mt-3 rounded-xl bg-theme-primary-soft p-3">
                                    <text font="semibold" class="text-[11] uppercase tracking-wider text-theme-primary-fg">{{ count($card['actions']) > 1 ? 'Actions recommandées' : 'Action recommandée' }}</text>
                                    @foreach ($card['actions'] as $action)
                                        <row class="w-full mt-2 items-start gap-2">
                                            <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="14" class="mt-[2] text-theme-primary-fg" />
                                            <text class="flex-1 text-[13] leading-[18px] text-theme-on-surface">{{ $action }}</text>
                                        </row>
                                    @endforeach
                                </column>
                            @endif
                            @if ($this->canEdit())
                            <row class="w-full mt-[14] gap-2">
                                <pressable ref="recommendation-{{ $card['id'] }}-reject" class="flex-1 h-[44] items-center justify-center rounded-xl border border-theme-outline bg-theme-surface" @press="reject({{ $card['id'] }})">
                                    <row class="items-center gap-[6]">
                                        <native:icon :ios="Ios::Xmark" :android="AndroidOutlined::Close" :size="16" class="text-theme-ink-muted" />
                                        <text font="semibold" class="text-sm text-theme-ink-muted">Pas intéressé</text>
                                    </row>
                                </pressable>
                                <pressable ref="recommendation-{{ $card['id'] }}-done" class="flex-1 h-[44] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="markDone({{ $card['id'] }})">
                                    <row class="items-center gap-[6]">
                                        <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="16" class="text-theme-on-primary" />
                                        <text font="semibold" class="text-sm text-theme-on-primary">Effectuée</text>
                                    </row>
                                </pressable>
                            </row>
                            @endif
                        </column>
                    </column>
                @empty
                    <column ref="recommendations-empty" class="w-full items-center rounded-3xl border-theme-line-strong border-[1.5] px-5 py-10">
                        <text font="semibold" class="text-center text-base text-theme-on-surface">Aucune recommandation ne correspond à ces filtres</text>
                        <text class="mt-[6] text-center text-[13] text-theme-ink-muted">Modifiez ou réinitialisez les filtres pour voir les autres recommandations.</text>
                    </column>
                @endforelse
            </column>
        @else
            <column class="w-full gap-[10]">
                <text font="semibold" class="ml-1 text-xs uppercase tracking-wider text-theme-on-surface-variant">{{ $viewIndex === 1 ? 'Effectuées · suivi de l’évolution' : 'Rejetées · ne seront plus proposées' }}</text>
                @forelse ($this->closedCards() as $card)
                    @php
                        $soft = ['success' => 'success-soft', 'info' => 'info-soft', 'warning' => 'warning-soft', 'muted' => 'surface-variant'][$card['tone']];
                        $fg = ['success' => 'success-fg', 'info' => 'info-fg', 'warning' => 'warning-fg', 'muted' => 'on-surface-variant'][$card['tone']];
                    @endphp
                    <row ref="recommendation-closed-{{ $card['id'] }}" class="w-full items-start gap-3 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                        <column class="h-[34] w-[34] items-center justify-center rounded-[10] bg-theme-{{ $soft }}">
                            <native:icon :ios="$card['method'] === 'reopen' ? Ios::Checkmark : Ios::Xmark" :android="$card['method'] === 'reopen' ? AndroidOutlined::Check : AndroidOutlined::Close" :size="16" class="text-theme-{{ $fg }}" />
                        </column>
                        <column class="flex-1 gap-1">
                            <text font="semibold" class="text-sm leading-[19px] text-theme-on-surface">{{ $card['title'] }}</text>
                            <text ref="recommendation-closed-{{ $card['id'] }}-status" font="semibold" class="text-xs text-theme-{{ $fg }}">{{ $card['status'] }}</text>
                        </column>
                        @if ($this->canEdit())
                        <pressable ref="recommendation-closed-{{ $card['id'] }}-undo" class="h-[34] px-3 items-center justify-center rounded-[10] border border-theme-outline bg-theme-surface" @press="{{ $card['method'] }}({{ $card['id'] }})">
                            <text font="semibold" class="text-[13] text-theme-ink-muted">{{ $card['undo'] }}</text>
                        </pressable>
                        @endif
                    </row>
                @empty
                    <column class="w-full items-center rounded-3xl border-theme-line-strong border-[1.5] px-5 py-8">
                        <text class="text-center text-sm text-theme-ink-muted">Rien ici pour le moment.</text>
                    </column>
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
