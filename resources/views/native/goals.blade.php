@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $cards = $this->cards();
    $openGoal = $this->openGoalDetails();
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-[96] gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Ventes</text>

        @include('native.partials.sales-sections', ['active' => 'goals'])

        <text class="-mt-1 text-[13] leading-[19px] text-theme-ink-muted">Fixez des objectifs de ventes, suivez le rythme attendu et anticipez la fin de période.</text>

        @if ($lastApiError)
            <row ref="goals-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @include('native.partials.segmented', [
            'ref' => 'goals-view',
            'options' => $this->viewLabels(),
            'selected' => $viewIndex,
            'method' => 'setView',
            'height' => 34,
        ])

        <column class="w-full gap-3">
            @forelse ($cards as $goal)
                <pressable ref="goal-{{ $goal['id'] }}" class="{{ $card }} p-4" @press="openGoal({{ $goal['id'] }})">
                    <row class="w-full items-start justify-between gap-[10]">
                        <column class="flex-1">
                            <row class="items-center gap-[6]">
                                <native:icon :ios="$goal['shared'] ? Ios::Person2 : Ios::PersonCropCircle" :android="$goal['shared'] ? AndroidOutlined::Group : AndroidOutlined::Person" :size="13" class="text-theme-on-surface-variant" />
                                <text class="text-xs text-theme-on-surface-variant">{{ $goal['metric'] }} · {{ $goal['period'] }}</text>
                            </row>
                            <text font="bold" class="mt-[3] text-base text-theme-on-surface">{{ $goal['title'] }}</text>
                        </column>
                        <row class="items-center gap-[5] rounded-md bg-theme-{{ $goal['status']['soft'] }} px-2 py-[2]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $goal['status']['dot'] }}" />
                            <text font="semibold" class="text-xs text-theme-{{ $goal['status']['fg'] }}">{{ $goal['status']['label'] }}</text>
                        </row>
                    </row>
                    @if ($goal['upcoming'])
                        <column class="w-full mt-3 rounded-[10] bg-theme-surface-variant px-3 py-[10]">
                            <text class="text-[13] text-theme-ink-muted">{{ $goal['upcoming'] }}</text>
                        </column>
                    @else
                        <column class="w-full mt-[10]">
                            @include('native.partials.goal-bar', ['bars' => $goal['bars'], 'tone' => $goal['status'], 'trackHeight' => 12])
                        </column>
                        <row class="w-full mt-2 items-end justify-between">
                            <row class="items-end gap-1">
                                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="text-[17] text-theme-on-surface">{{ $goal['value'] }}</text>
                                <text class="text-[13] text-theme-ink-muted">sur {{ $goal['target'] }}</text>
                            </row>
                            <text font="bold" class="text-[15] text-theme-on-surface">{{ $goal['bars']['percent'] }} %</text>
                        </row>
                        <column class="w-full mt-[6]">
                            @foreach ($goal['hints'] as $hint)
                                <text class="text-xs leading-[17px] text-theme-on-surface-variant">{{ $hint }}</text>
                            @endforeach
                        </column>
                    @endif
                </pressable>
            @empty
                <column ref="goals-empty" class="{{ $card }} items-center p-6 gap-2">
                    <native:icon :ios="Ios::Flag" :android="AndroidOutlined::Flag" :size="22" class="text-theme-on-surface-variant" />
                    <text class="text-center text-sm text-theme-on-surface-variant">Aucun objectif ici pour le moment.</text>
                </column>
            @endforelse
        </column>

        @if ($viewIndex === 0 && $this->suggestionRows() !== [])
            <column ref="goals-suggestions" class="w-full rounded-3xl border-theme-line-strong border-[1.5] p-4">
                <row class="items-center gap-2">
                    <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="16" class="text-theme-primary-fg" />
                    <text font="semibold" class="text-[15] text-theme-on-surface">Objectifs suggérés pour votre boutique</text>
                </row>
                @foreach ($this->suggestionRows() as $suggestion)
                    <row class="w-full mt-3 items-center gap-3">
                        <column class="flex-1">
                            <text font="semibold" class="text-sm text-theme-on-surface">{{ $suggestion['label'] }}</text>
                            <text class="text-xs text-theme-on-surface-variant">Niveau réaliste, calibré sur votre historique</text>
                        </column>
                        <pressable ref="goals-suggestion-{{ $suggestion['metric'] }}" class="h-[36] px-[14] items-center justify-center rounded-full bg-theme-primary-soft" @press="createSuggested('{{ $suggestion['metric'] }}')">
                            <text font="bold" class="text-[13] text-theme-primary-fg">Créer</text>
                        </pressable>
                    </row>
                @endforeach
            </column>
        @endif

        <native:bottom-sheet ref="goal-history-sheet" :visible="$openGoal !== null" detents="medium,large" @dismiss="closeGoal">
            @if ($openGoal)
                <column class="w-full px-5 pt-[10] pb-[32]">
                    <text font="bold" class="text-[19] text-theme-on-surface">Historique — {{ $openGoal['title'] }}</text>
                    <text class="mt-[2] text-[13] text-theme-on-surface-variant">Objectif : {{ $openGoal['target'] }}</text>
                    <row class="w-full mt-[14] gap-[6] py-2">
                        <text font="semibold" class="flex-1 text-[11] uppercase tracking-wider text-theme-on-surface-variant">Période</text>
                        <text font="semibold" class="w-[76] text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Objectif</text>
                        <text font="semibold" class="w-[76] text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Réalisé</text>
                        <text font="semibold" class="w-[64] text-right text-[11] uppercase tracking-wider text-theme-on-surface-variant">Résultat</text>
                    </row>
                    <column class="w-full h-[1] bg-theme-outline" />
                    @forelse ($openGoal['rows'] as $row)
                        <row class="w-full gap-[6] py-[10] items-center">
                            <text font="semibold" class="flex-1 text-[13] text-theme-on-surface">{{ $row['period'] }}</text>
                            <text class="w-[76] text-right text-[13] text-theme-on-surface-variant">{{ $row['target'] }}</text>
                            <text font="semibold" class="w-[76] text-right text-[13] text-theme-on-surface">{{ $row['actual'] }}</text>
                            <row class="w-[64] justify-end">
                                <column class="rounded-[5] px-[6] py-[2] {{ $row['reached'] ? 'bg-theme-success-soft' : 'bg-theme-danger-soft' }}">
                                    <text font="bold" class="text-[11] {{ $row['reached'] ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $row['reached'] ? 'Atteint' : 'Manqué' }}</text>
                                </column>
                            </row>
                        </row>
                        <column class="w-full h-[1] bg-theme-outline" />
                    @empty
                        <text class="py-3 text-[13] text-theme-on-surface-variant">Aucune période clôturée pour le moment.</text>
                    @endforelse
                    @if ($openGoal['canEdit'])
                        <row class="w-full mt-4 gap-[10]">
                            <pressable ref="goal-archive" class="flex-1 h-[48] items-center justify-center rounded-[14] border border-theme-outline bg-theme-surface" @press="archiveGoal">
                                <text font="semibold" class="text-sm text-theme-ink-muted">Archiver</text>
                            </pressable>
                            <pressable ref="goal-edit" class="flex-1 h-[48] items-center justify-center rounded-full bg-theme-primary" @press="editGoal">
                                <text font="semibold" class="text-sm text-theme-on-primary">Modifier l'objectif</text>
                            </pressable>
                        </row>
                    @endif
                </column>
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
<native:fab ref="goals-new" icon="plus" label="Nouvel objectif" corner-radius="18" edge-offset="20" bottom-offset="20" @tap="newGoal" a11y-label="Nouvel objectif" />
