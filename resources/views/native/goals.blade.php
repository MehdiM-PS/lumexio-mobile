@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    $cards = $this->cards();
    $openGoal = $this->openGoalDetails();
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Ventes', 'addAction' => 'newGoal', 'addLabel' => 'Nouvel objectif'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.sales-sections', ['active' => 'goals'])

        <text class="px-1 text-[15] leading-[20px] text-theme-on-surface-variant">Fixez des objectifs de ventes, suivez le rythme attendu et anticipez la fin de période.</text>

        @if ($lastApiError)
            <row ref="goals-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <native:button-group ref="goals-view" class="w-full" :options="$this->viewLabels()" :value="$viewIndex" @change="setView" a11y-label="Objectifs affichés" />

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'goals-loading', 'class' => '-mt-[7] -mb-[8]'])

        <column class="w-full gap-3">
            @forelse ($cards as $goal)
                <pressable ref="goal-{{ $goal['id'] }}" class="{{ $card }} p-4" @press="openGoal({{ $goal['id'] }})" a11y-label="{{ $goal['title'] }}, {{ $goal['status']['label'] }}">
                    <row class="w-full items-start justify-between gap-[10]">
                        <column class="flex-1">
                            <row class="items-center gap-[6]">
                                <native:icon :ios="$goal['shared'] ? Ios::Person2 : Ios::PersonCropCircle" :android="$goal['shared'] ? AndroidOutlined::Group : AndroidOutlined::Person" :size="13" class="text-theme-on-surface-variant" />
                                <text class="text-[13] text-theme-on-surface-variant">{{ $goal['metric'] }} · {{ $goal['period'] }}</text>
                            </row>
                            <text font="display" class="mt-1 text-[19] tracking-tight text-theme-on-surface">{{ $goal['title'] }}</text>
                        </column>
                        <row class="items-center gap-[5] rounded-full bg-theme-{{ $goal['status']['soft'] }} px-2 py-[3]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $goal['status']['dot'] }}" />
                            <text font="semibold" class="text-[13] text-theme-{{ $goal['status']['fg'] }}">{{ $goal['status']['label'] }}</text>
                        </row>
                    </row>
                    @if ($goal['upcoming'])
                        <column class="w-full mt-3 rounded-[14] bg-theme-surface-variant px-3 py-[10]">
                            <text class="text-[15] text-theme-ink-muted">{{ $goal['upcoming'] }}</text>
                        </column>
                    @else
                        <column class="w-full mt-[10]">
                            @include('native.partials.goal-bar', ['bars' => $goal['bars'], 'tone' => $goal['status'], 'trackHeight' => 12])
                        </column>
                        <row class="w-full mt-2 items-end justify-between">
                            <row class="items-end gap-1">
                                <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="text-[22] tracking-tight text-theme-on-surface">{{ $goal['value'] }}</text>
                                <text class="pb-[2] text-[15] text-theme-ink-muted">sur {{ $goal['target'] }}</text>
                            </row>
                            <text font="semibold" class="pb-[2] text-[15] text-theme-on-surface">{{ $goal['bars']['percent'] }} %</text>
                        </row>
                        <column class="w-full mt-[6]">
                            @foreach ($goal['hints'] as $hint)
                                <text class="text-[13] leading-[18px] text-theme-on-surface-variant">{{ $hint }}</text>
                            @endforeach
                        </column>
                    @endif
                </pressable>
            @empty
                <column ref="goals-empty" class="{{ $card }} items-center p-6 gap-2">
                    <native:icon :ios="Ios::Flag" :android="AndroidOutlined::Flag" :size="22" class="text-theme-on-surface-variant" />
                    <text class="text-center text-[15] text-theme-on-surface-variant">Aucun objectif ici pour le moment.</text>
                </column>
            @endforelse
        </column>

        @if ($viewIndex === 0 && $this->suggestionRows() !== [])
            @include('native.partials.section-header', ['title' => 'Objectifs suggérés'])
            <column ref="goals-suggestions" class="{{ $card }}">
                <row class="w-full items-center gap-2 px-4 pt-3 pb-2">
                    <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="14" class="text-theme-on-surface-variant" />
                    <text class="flex-1 text-[13] text-theme-on-surface-variant">Niveaux réalistes, calibrés sur votre historique</text>
                </row>
                @foreach ($this->suggestionRows() as $suggestion)
                    <column class="h-[1] ml-4 bg-theme-outline" />
                    <row class="w-full items-center gap-3 px-4 py-[10]">
                        <text class="flex-1 text-[16] text-theme-on-surface">{{ $suggestion['label'] }}</text>
                        <pressable ref="goals-suggestion-{{ $suggestion['metric'] }}" class="h-[30] px-[14] items-center justify-center rounded-full bg-theme-surface-variant" @press="createSuggested('{{ $suggestion['metric'] }}')" a11y-label="Créer l'objectif {{ $suggestion['label'] }}">
                            @if ($creatingSuggestion && $creatingMetric === $suggestion['metric'])
                                <activity-indicator size="small" />
                            @else
                                <text font="semibold" class="text-[15] text-theme-primary-fg">Créer</text>
                            @endif
                        </pressable>
                    </row>
                @endforeach
            </column>
        @endif

        <native:bottom-sheet ref="goal-history-sheet" :visible="$openGoal !== null" detents="medium,large" :title="$openGoal['title'] ?? 'Historique'" close-label="Fermer" @dismiss="closeGoal">
            @if ($openGoal)
                <native:scroll-view class="w-full h-full">
                    <column class="w-full px-4 pt-2 pb-8 gap-3">
                        <text class="px-1 text-[15] text-theme-on-surface-variant">Objectif : {{ $openGoal['target'] }}</text>
                        <column class="w-full rounded-[22] bg-theme-surface-variant">
                            @if ($loadingHistory)
                                <row ref="goal-history-loading" class="w-full justify-center py-4">
                                    <activity-indicator size="small" />
                                </row>
                            @endif
                            @forelse ($openGoal['rows'] as $row)
                                @unless ($loop->first)
                                    <column class="h-[1] ml-4 bg-theme-outline" />
                                @endunless
                                <row class="w-full items-center gap-3 px-4 py-[11]">
                                    <column class="flex-1 gap-0">
                                        <text class="text-[16] text-theme-on-surface">{{ $row['period'] }}</text>
                                        <text class="text-[13] text-theme-on-surface-variant">{{ $row['actual'] }} sur {{ $row['target'] }}</text>
                                    </column>
                                    <row class="items-center gap-[5] rounded-full px-2 py-[3] {{ $row['reached'] ? 'bg-theme-success-soft' : 'bg-theme-danger-soft' }}">
                                        <native:icon :ios="$row['reached'] ? Ios::Checkmark : Ios::Xmark" :android="$row['reached'] ? AndroidOutlined::Check : AndroidOutlined::Close" :size="11" class="{{ $row['reached'] ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}" />
                                        <text font="semibold" class="text-[13] {{ $row['reached'] ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ $row['reached'] ? 'Atteint' : 'Manqué' }}</text>
                                    </row>
                                </row>
                            @empty
                                @unless ($loadingHistory)
                                    <text class="p-4 text-[15] text-theme-on-surface-variant">Aucune période clôturée pour le moment.</text>
                                @endunless
                            @endforelse
                        </column>
                        @if ($openGoal['canEdit'])
                            <column class="w-full mt-2 gap-2">
                                <pressable ref="goal-edit" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="editGoal">
                                    <text font="semibold" class="text-[16] text-theme-on-primary">Modifier l'objectif</text>
                                </pressable>
                                <pressable ref="goal-archive" class="w-full h-[44] items-center justify-center" @press="archiveGoal">
                                    @if ($archiving)
                                        <activity-indicator size="small" />
                                    @else
                                        <text font="semibold" class="text-[16] text-theme-danger-fg">Archiver</text>
                                    @endif
                                </pressable>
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
