@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\NativeComponents\Screens\GoalForm')
@php
    // An inset-grouped form, as in Settings or a new Calendar event: one cream
    // group per topic, label leading and control trailing in each row, with a
    // grey caption above the group and a footnote under it.
    $group = 'w-full rounded-[22] bg-theme-surface';
    $caption = 'px-4 pt-3 pb-[6] text-[13] text-theme-on-surface-variant';
    $footnote = 'px-4 pt-[6] text-[13] leading-[18px] text-theme-on-surface-variant';
    $row = 'w-full items-center gap-3 px-4 py-[11]';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $recurring = $kind === 'recurring';
@endphp
{{-- Always a fresh native_root_stack when pushed from the tabs, hence the
explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="{{ $goalId === null ? 'Nouvel objectif' : 'Modifier l’objectif' }}" back />

<scroll-view fill>
    <column class="w-full px-4 pt-2 pb-8">
        @if ($lastApiError)
            <row ref="goal-form-error" class="w-full mb-3 items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="{{ $group }}">
            <row class="{{ $row }}">
                <text class="text-[16] text-theme-on-surface">Nom</text>
                <native:bare-text-input ref="goal-form-name" native:model="name" placeholder="Facultatif" a11y-label="Nom de l'objectif" class="flex-1 text-right text-[16] text-theme-on-surface" />
            </row>
        </column>

        <text class="{{ $caption }} mt-3">Indicateur</text>
        <row class="w-full flex-wrap gap-2">
            @foreach ($metrics as $key => $metricLabel)
                @php $isSelected = $key === $metric; @endphp
                <pressable ref="goal-form-metric-{{ $key }}" class="h-[34] px-[14] items-center justify-center rounded-full {{ $isSelected ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="selectMetric('{{ $key }}')" a11y-label="{{ $metricLabel }}{{ $isSelected ? ', sélectionné' : '' }}">
                    <text font="{{ $isSelected ? 'semibold' : 'medium' }}" class="text-[14] {{ $isSelected ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $metricLabel }}</text>
                </pressable>
            @endforeach
        </row>

        <text class="{{ $caption }} mt-3">Période</text>
        <column class="{{ $group }} p-3 gap-3">
            <native:button-group ref="goal-form-kind" class="w-full" :options="['Récurrent', 'Ponctuel']" :value="$recurring ? 0 : 1" @change="setKind" a11y-label="Type d'objectif" />
            @if ($recurring)
                <native:button-group ref="goal-form-period" class="w-full" :options="array_values(GoalForm::PERIODS)" :value="(int) array_search($period, array_keys(GoalForm::PERIODS), true)" @change="selectPeriodAt" a11y-label="Période" />
            @endif
        </column>
        @unless ($recurring)
            <column class="{{ $group }} mt-3">
                <row class="{{ $row }} py-[7]">
                    <text class="flex-1 text-[16] text-theme-on-surface">Début</text>
                    <native:date-picker ref="goal-form-start" native:model="startsOn" mode="date" a11y-label="Début" />
                </row>
                <column class="{{ $separator }}" />
                <row class="{{ $row }} py-[7]">
                    <text class="flex-1 text-[16] text-theme-on-surface">Fin</text>
                    <native:date-picker ref="goal-form-end" native:model="endsOn" mode="date" a11y-label="Fin" />
                </row>
            </column>
        @endunless

        <row class="w-full mt-3 items-center justify-between">
            <text class="{{ $caption }}">Objectif (≥)</text>
            @if ($loadingSuggestion)
                <row ref="goal-form-suggesting" class="items-center gap-[6] pr-4 pt-3 pb-[6]">
                    <activity-indicator size="small" />
                    <text class="text-[13] text-theme-on-surface-variant">Calcul de la suggestion…</text>
                </row>
            @elseif ($this->isSuggested())
                <row ref="goal-form-suggested" class="items-center gap-[5] mr-4 mt-3 mb-[6] rounded-full bg-theme-primary-soft px-2 py-[3]">
                    <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="11" class="text-theme-primary-fg" />
                    <text font="semibold" class="text-[12] text-theme-primary-fg">Suggéré</text>
                </row>
            @endif
        </row>
        <column class="{{ $group }}">
            <row class="{{ $row }} py-[10]">
                <native:bare-text-input ref="goal-form-target" native:model="target" keyboard="decimal" font="display" a11y-label="Objectif" class="flex-1 text-[28] tracking-tight text-theme-on-surface" />
                <text font="semibold" class="text-[17] text-theme-on-surface-variant">{{ $this->unit() }}</text>
            </row>
            @if ($recurring && $period !== 'year')
                <column class="{{ $separator }}" />
                <row class="{{ $row }} py-[9]">
                    <text class="flex-1 text-[16] leading-[21px] text-theme-on-surface">{{ $this->seasonalLabel() }}</text>
                    <native:toggle ref="goal-form-seasonal" :value="$autoSeasonal" @change="toggleSeasonal" a11y-label="{{ $this->seasonalLabel() }}" />
                </row>
            @endif
        </column>
        @if ($suggestionExplanation)
            <pressable ref="goal-form-why" class="self-start px-4 pt-2 pb-[2]" @press="toggleWhy">
                <text font="semibold" class="text-[13] text-theme-primary-fg">{{ $showWhy ? 'Masquer l’explication' : 'Pourquoi cette valeur ?' }}</text>
            </pressable>
            @if ($showWhy)
                <text class="{{ $footnote }}">Niveau réaliste, calibré sur votre historique : {{ $suggestionExplanation }}</text>
            @endif
        @endif

        @if ($recurring)
            <text class="{{ $caption }} mt-3">Objectifs spécifiques</text>
            <column ref="goal-form-overrides" class="{{ $group }}">
                @foreach ($overrides as $index => $override)
                    <row class="{{ $row }} py-[7]">
                        <pressable ref="goal-form-remove-override-{{ $index }}" class="h-[28] w-[28] items-center justify-center" @press="removeOverride({{ $index }})" a11y-label="Retirer {{ $this->overridePeriodLabel($override['period_start']) }}">
                            <native:icon :ios="Ios::MinusCircleFill" :android="AndroidOutlined::RemoveCircle" :size="22" class="text-theme-destructive" />
                        </pressable>
                        <text class="flex-1 text-[16] text-theme-on-surface">{{ $this->overridePeriodLabel($override['period_start']) }}</text>
                        @if ($override['suggested'] ?? false)
                            <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="12" a11y-label="Suggéré" class="text-theme-primary-fg" />
                        @endif
                        <native:bare-text-input ref="goal-form-override-{{ $index }}" :value="$override['target']" @change="updateOverride({{ $index }})" keyboard="decimal" a11y-label="Objectif {{ $this->overridePeriodLabel($override['period_start']) }}" class="w-[96] text-right text-[16] text-theme-on-surface" />
                    </row>
                    <column class="h-[1] ml-[56] bg-theme-outline" />
                @endforeach
                <pressable ref="goal-form-add-override" class="w-full" @press="addOverride" a11y-label="Ajouter un objectif spécifique">
                    <row class="{{ $row }}">
                        <native:icon :ios="Ios::PlusCircleFill" :android="AndroidOutlined::AddCircle" :size="22" class="text-theme-success" />
                        <text class="flex-1 text-[16] text-theme-primary-fg">Ajouter une période</text>
                    </row>
                </pressable>
            </column>
            <text class="{{ $footnote }}">Remplace l'objectif pour une période donnée (soldes, saisonnalité).</text>
        @endif

        <text class="{{ $caption }} mt-3">Visibilité</text>
        <column class="{{ $group }} p-3">
            <native:button-group ref="goal-form-visibility" class="w-full" :options="['Partagé avec l’équipe', 'Personnel']" :value="$visibility === 'personal' ? 1 : 0" @change="selectVisibilityAt" a11y-label="Visibilité" />
        </column>
    </column>
</scroll-view>

<native:bottom-bar class="glass">
    <column class="w-full px-4 pt-3 pb-2">
        <pressable ref="goal-form-submit" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="save" a11y-label="{{ $goalId === null ? 'Créer l’objectif' : 'Enregistrer' }}">
            @if ($saving)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-[16] text-theme-on-primary">{{ $goalId === null ? 'Créer l’objectif' : 'Enregistrer' }}</text>
            @endif
        </pressable>
    </column>
</native:bottom-bar>
