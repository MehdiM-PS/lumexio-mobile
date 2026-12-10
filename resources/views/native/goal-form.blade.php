@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\GoalForm')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-4';
    $label = 'text-sm text-theme-ink-muted';
    $field = 'w-full py-[14] px-[14] rounded-xl border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
    $recurring = $kind === 'recurring';
@endphp
{{-- Always a fresh native_root_stack when pushed from the tabs, hence the
explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="{{ $goalId === null ? 'Nouvel objectif' : 'Modifier l’objectif' }}" back />

<scroll-view fill>
    <column class="w-full px-5 pt-3 pb-6 gap-[14]">
        @if ($lastApiError)
            <row ref="goal-form-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="{{ $card }} gap-[14]">
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Nom (facultatif)</text>
                <native:bare-text-input ref="goal-form-name" native:model="name" placeholder="Ex : CA mensuel" a11y-label="Nom de l'objectif" class="{{ $field }}" />
            </column>
            <column class="w-full">
                <text font="medium" class="{{ $label }}">Indicateur</text>
                <column class="w-full mt-2 gap-2">
                    @foreach (array_chunk($metrics, 2, true) as $metricRow)
                        <row class="w-full gap-2">
                            @foreach ($metricRow as $key => $metricLabel)
                                @php $isSelected = $key === $metric; @endphp
                                <pressable ref="goal-form-metric-{{ $key }}" class="flex-1 h-[44] px-3 justify-center rounded-full {{ $isSelected ? 'border-theme-primary bg-theme-primary-soft' : 'border-theme-outline bg-theme-surface' }} border-[1.5]" @press="selectMetric('{{ $key }}')" a11y-label="{{ $metricLabel }}">
                                    <text font="semibold" class="text-[13] {{ $isSelected ? 'text-theme-primary-fg' : 'text-theme-ink-muted' }}">{{ $metricLabel }}</text>
                                </pressable>
                            @endforeach
                        </row>
                    @endforeach
                </column>
            </column>
        </column>

        <column class="{{ $card }} gap-[14]">
            <column class="w-full gap-2">
                <text font="medium" class="{{ $label }}">Type</text>
                @include('native.partials.segmented', [
                    'ref' => 'goal-form-kind',
                    'options' => ['Récurrent', 'Ponctuel (dates)'],
                    'selected' => $recurring ? 0 : 1,
                    'method' => 'setKind',
                ])
            </column>
            @if ($recurring)
                <column class="w-full gap-2">
                    <text font="medium" class="{{ $label }}">Période</text>
                    <row class="w-full gap-2">
                        @foreach (GoalForm::PERIODS as $key => $periodLabel)
                            @php $isSelected = $key === $period; @endphp
                            <pressable ref="goal-form-period-{{ $key }}" class="flex-1 h-[38] items-center justify-center rounded-full border {{ $isSelected ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="selectPeriod('{{ $key }}')">
                                <text font="semibold" class="text-[13] {{ $isSelected ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $periodLabel }}</text>
                            </pressable>
                        @endforeach
                    </row>
                </column>
            @else
                <row class="w-full gap-[10]">
                    <column class="flex-1 gap-[6]">
                        <text font="medium" class="{{ $label }}">Début</text>
                        <native:date-picker ref="goal-form-start" native:model="startsOn" mode="date" a11y-label="Début" />
                    </column>
                    <column class="flex-1 gap-[6]">
                        <text font="medium" class="{{ $label }}">Fin</text>
                        <native:date-picker ref="goal-form-end" native:model="endsOn" mode="date" a11y-label="Fin" />
                    </column>
                </row>
            @endif
        </column>

        <column class="{{ $card }} gap-3">
            <row class="w-full items-end justify-between">
                <text font="medium" class="{{ $label }}">Objectif (≥)</text>
                @if ($this->isSuggested())
                    <row ref="goal-form-suggested" class="items-center gap-[5] rounded-md bg-theme-primary-soft px-2 py-[2]">
                        <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="12" class="text-theme-primary-fg" />
                        <text font="bold" class="text-xs text-theme-primary-fg">Suggéré</text>
                    </row>
                @endif
            </row>
            <row class="w-full h-[56] items-center rounded-xl border border-theme-outline bg-theme-surface pl-4 pr-4">
                <native:bare-text-input ref="goal-form-target" native:model="target" keyboard="decimal" font="bold" a11y-label="Objectif" class="flex-1 text-2xl text-theme-on-surface" />
                <text font="semibold" class="text-lg text-theme-on-surface-variant">{{ $this->unit() }}</text>
            </row>
            @if ($suggestionExplanation)
                <pressable ref="goal-form-why" class="self-start py-[2]" @press="toggleWhy">
                    <text font="semibold" class="text-[13] text-theme-primary-fg">Pourquoi ?</text>
                </pressable>
                @if ($showWhy)
                    <column class="w-full rounded-xl bg-theme-surface-variant p-3">
                        <text class="text-[13] leading-[19px] text-theme-ink-muted">Niveau réaliste, calibré sur votre historique : {{ $suggestionExplanation }}</text>
                    </column>
                @endif
            @endif
            @if ($recurring && $period !== 'year')
                <pressable ref="goal-form-seasonal" class="w-full py-1" @press="toggleSeasonal" a11y-label="{{ $this->seasonalLabel() }}" a11y-hint="{{ $autoSeasonal ? 'Activé' : 'Désactivé' }}">
                    <row class="w-full items-center justify-between gap-3">
                        <text font="medium" class="flex-1 text-sm text-theme-on-surface">{{ $this->seasonalLabel() }}</text>
                        @include('native.partials.switch', ['on' => $autoSeasonal])
                    </row>
                </pressable>
            @endif
        </column>

        @if ($recurring)
            <column ref="goal-form-overrides" class="{{ $card }}">
                <row class="w-full items-center justify-between">
                    <text font="semibold" class="text-[15] text-theme-on-surface">Objectifs spécifiques</text>
                    <pressable ref="goal-form-add-override" class="h-[32] px-[10] items-center justify-center rounded-full border border-theme-outline bg-theme-surface" @press="addOverride">
                        <text font="semibold" class="text-[13] text-theme-primary-fg">+ Ajouter</text>
                    </pressable>
                </row>
                <text class="mt-1 text-xs text-theme-on-surface-variant">Remplace l'objectif pour une période donnée (soldes, saisonnalité).</text>
                @foreach ($overrides as $index => $override)
                    <row class="w-full items-center gap-[10] py-[10]">
                        <text font="semibold" class="flex-1 text-sm text-theme-on-surface">{{ $this->overridePeriodLabel($override['period_start']) }}</text>
                        <native:bare-text-input ref="goal-form-override-{{ $index }}" :value="$override['target']" @change="updateOverride({{ $index }})" keyboard="decimal" font="bold" a11y-label="Objectif {{ $this->overridePeriodLabel($override['period_start']) }}" class="w-[96] text-right text-sm text-theme-on-surface" />
                        @if ($override['suggested'] ?? false)
                            <column class="rounded-[5] bg-theme-primary-soft px-[6] py-[1]">
                                <text font="bold" class="text-[11] text-theme-primary-fg">Suggéré</text>
                            </column>
                        @endif
                        <pressable ref="goal-form-remove-override-{{ $index }}" class="h-[32] w-[32] items-center justify-center rounded-[9]" @press="removeOverride({{ $index }})" a11y-label="Retirer {{ $this->overridePeriodLabel($override['period_start']) }}">
                            <native:icon :ios="Ios::Xmark" :android="AndroidOutlined::Close" :size="16" class="text-theme-on-surface-variant" />
                        </pressable>
                    </row>
                    <column class="w-full h-[1] bg-theme-outline" />
                @endforeach
            </column>
        @endif

        <column class="{{ $card }}">
            <text font="medium" class="{{ $label }}">Visibilité</text>
            <row class="w-full mt-2 gap-2">
                @foreach (['shared' => ['Partagé avec l’équipe', Ios::Person2, AndroidOutlined::Group], 'personal' => ['Personnel', Ios::PersonCropCircle, AndroidOutlined::Person]] as $key => [$visibilityLabel, $ios, $android])
                    @php $isSelected = $key === $visibility; @endphp
                    <pressable ref="goal-form-visibility-{{ $key }}" class="flex-1 p-3 rounded-xl {{ $isSelected ? 'border-theme-primary bg-theme-primary-soft' : 'border-theme-outline bg-theme-surface' }} border-[1.5]" @press="selectVisibility('{{ $key }}')" a11y-label="{{ $visibilityLabel }}">
                        <native:icon :ios="$ios" :android="$android" :size="18" class="text-theme-primary-fg" />
                        <text font="semibold" class="mt-[6] text-[13] text-theme-on-surface">{{ $visibilityLabel }}</text>
                    </pressable>
                @endforeach
            </row>
        </column>
    </column>
</scroll-view>

<native:bottom-bar>
    <column class="w-full px-5 pt-[14] pb-2">
        <pressable ref="goal-form-submit" class="w-full h-[54] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="save" a11y-label="{{ $goalId === null ? 'Créer l’objectif' : 'Enregistrer' }}">
            @if ($saving)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-base text-theme-on-primary">{{ $goalId === null ? 'Créer l’objectif' : 'Enregistrer' }}</text>
            @endif
        </pressable>
    </column>
</native:bottom-bar>
