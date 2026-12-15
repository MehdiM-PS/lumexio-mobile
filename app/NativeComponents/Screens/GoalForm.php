<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Support\GoalPresenter;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Nouvel objectif / Modifier l'objectif — POST or PATCH
 * /shops/{shop}/goals, with the API's realistic suggestion pre-filled for
 * the metrics and periods it can calibrate.
 */
#[Lazy]
class GoalForm extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;

    public const PERIODS = ['month' => 'Mensuel', 'quarter' => 'Trimestriel', 'year' => 'Annuel'];

    private const SUGGESTABLE_METRICS = ['revenue', 'orders', 'average_order_value', 'new_customers'];

    private const SUGGESTABLE_PERIODS = ['month', 'quarter'];

    public ?int $goalId = null;

    public string $name = '';

    public string $metric = 'revenue';

    public string $kind = 'recurring';

    public string $period = 'month';

    public string $startsOn = '';

    public string $endsOn = '';

    public string $target = '';

    public ?float $suggestedTarget = null;

    public ?string $suggestionExplanation = null;

    public bool $showWhy = false;

    public bool $autoSeasonal = true;

    public string $visibility = 'shared';

    /** [{period_start: 'Y-m-01', target: string}] */
    public array $overrides = [];

    public bool $saving = false;

    /** The realistic target is being fetched for the new metric or period. */
    public bool $loadingSuggestion = false;

    public function mount(): void
    {
        $this->goalId = filled($id = $this->param('id')) ? (int) $id : null;
        $this->startsOn = today()->addDay()->toDateString();
        $this->endsOn = today()->addDays(7)->toDateString();

        // The #[Lazy] placeholder covers the first load, so it runs inline.
        $this->fetchInline(fn () => $this->goalId !== null ? $this->loadGoal() : $this->loadSuggestion());
    }

    private function shopId(): ?string
    {
        return LocalState::current()->shop_id;
    }

    private function loadGoal(): void
    {
        $this->fetchApi(['goal' => ["/shops/{$this->shopId()}/goals/{$this->goalId}"]], fn (array $r) => $this->fillFromGoal($r['goal']['goal'] ?? null));
    }

    private function fillFromGoal(?array $goal): void
    {
        if (! $goal) {
            return;
        }

        $this->name = (string) ($goal['name'] ?? '');
        $this->metric = $goal['metric'];
        $this->kind = $goal['kind'];
        $this->period = $goal['period'] ?? 'month';
        $this->startsOn = (string) ($goal['starts_on'] ?? $this->startsOn);
        $this->endsOn = (string) ($goal['ends_on'] ?? $this->endsOn);
        $this->target = $this->formatInput((float) $goal['target']);
        $this->autoSeasonal = (bool) ($goal['auto_seasonal'] ?? false);
        $this->visibility = $goal['visibility'] ?? 'shared';
        $this->overrides = array_map(fn (array $override) => [
            'period_start' => $override['period_start'],
            'target' => $this->formatInput((float) $override['target']),
            'suggested' => ($override['source'] ?? null) === 'seasonal',
        ], $goal['overrides'] ?? []);
    }

    private function loadSuggestion(): void
    {
        $this->suggestedTarget = null;
        $this->suggestionExplanation = null;

        if ($this->kind !== 'recurring'
            || ! in_array($this->metric, self::SUGGESTABLE_METRICS, true)
            || ! in_array($this->period, self::SUGGESTABLE_PERIODS, true)) {
            return;
        }

        $this->fetchApi(['suggestion' => ["/shops/{$this->shopId()}/goal-suggestions", [
            'metric' => $this->metric,
            'period' => $this->period,
        ]]], function (array $r): void {
            $suggestion = $r['suggestion']['suggestion'] ?? null;

            if ($suggestion) {
                $this->suggestedTarget = (float) $suggestion['realistic'];
                $this->suggestionExplanation = $this->explanationText($suggestion['explanation'] ?? null);
                $this->target = $this->formatInput($this->suggestedTarget);
            }
        }, 'loadingSuggestion');
    }

    /**
     * The API sends the "why" as structured figures; older payloads sent a
     * ready-made sentence, which is kept as-is.
     *
     * @param  string|array{recent_level?: float, seasonal_effect_pct?: float|null, track_record?: array{hits: int, tested: int}, median_error_pct?: float}|null  $explanation
     */
    private function explanationText(string|array|null $explanation): ?string
    {
        if (! is_array($explanation)) {
            return $explanation ?: null;
        }

        $unit = $this->unit() === '' ? '' : ' '.$this->unit();
        $parts = [];

        if (isset($explanation['recent_level'])) {
            $parts[] = 'niveau récent '.number_format((float) $explanation['recent_level'], 0, ',', ' ').$unit;
        }
        if (isset($explanation['seasonal_effect_pct'])) {
            $effect = (float) $explanation['seasonal_effect_pct'];
            $parts[] = 'effet saisonnier '.($effect >= 0 ? '+' : '−').number_format(abs($effect), 0, ',', ' ').' %';
        }
        if (($explanation['track_record']['tested'] ?? 0) > 0) {
            $parts[] = "atteint {$explanation['track_record']['hits']} fois sur {$explanation['track_record']['tested']} par le passé";
        }
        if (isset($explanation['median_error_pct'])) {
            $parts[] = 'écart médian '.number_format((float) $explanation['median_error_pct'], 1, ',', ' ').' %';
        }

        return $parts === [] ? null : implode(' · ', $parts).'.';
    }

    private function formatInput(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',');
    }

    private function parseInput(string $value): float
    {
        return (float) str_replace([' ', "\u{202F}", "\u{A0}", ','], ['', '', '', '.'], $value);
    }

    public function selectMetric(string $metric): void
    {
        $this->metric = $metric;
        $this->showWhy = false;
        $this->loadSuggestion();
    }

    public function setKind(int $index): void
    {
        $this->kind = $index === 0 ? 'recurring' : 'one_off';
        $this->loadSuggestion();
    }

    public function selectPeriod(string $period): void
    {
        $this->period = $period;
        $this->loadSuggestion();
    }

    public function toggleWhy(): void
    {
        $this->showWhy = ! $this->showWhy;
    }

    public function toggleSeasonal(): void
    {
        $this->autoSeasonal = ! $this->autoSeasonal;
    }

    /** The Période segmented control's pick, by its index in PERIODS. */
    public function selectPeriodAt(int $index): void
    {
        $this->selectPeriod(array_keys(self::PERIODS)[$index] ?? 'month');
    }

    public function selectVisibility(string $visibility): void
    {
        $this->visibility = $visibility;
    }

    /** The Visibilité segmented control's pick: 0 shared, 1 personal. */
    public function selectVisibilityAt(int $index): void
    {
        $this->selectVisibility($index === 1 ? 'personal' : 'shared');
    }

    /** Adds the period after the last override (or the next one), at the current target. */
    public function addOverride(): void
    {
        $months = ['month' => 1, 'quarter' => 3, 'year' => 12][$this->period];
        $last = collect($this->overrides)->max('period_start');
        $start = $last
            ? Carbon::parse($last)->addMonthsNoOverflow($months)
            : match ($this->period) {
                'quarter' => today()->firstOfQuarter()->addMonthsNoOverflow(3),
                'year' => today()->startOfYear()->addYear(),
                default => today()->startOfMonth()->addMonthNoOverflow(),
            };

        $this->overrides[] = ['period_start' => $start->toDateString(), 'target' => $this->target, 'suggested' => false];
    }

    public function updateOverride(int $index, string $value): void
    {
        if (isset($this->overrides[$index])) {
            $this->overrides[$index]['target'] = $value;
        }
    }

    public function removeOverride(int $index): void
    {
        unset($this->overrides[$index]);
        $this->overrides = array_values($this->overrides);
    }

    public function overridePeriodLabel(string $periodStart): string
    {
        $date = Carbon::parse($periodStart);

        return match ($this->period) {
            'quarter' => 'T'.$date->quarter.' '.$date->year,
            'year' => (string) $date->year,
            default => ucfirst($date->locale('fr')->isoFormat('MMMM YYYY')),
        };
    }

    public function unit(): string
    {
        return match ($this->metric) {
            'orders', 'new_customers' => '',
            'margin_rate' => '%',
            default => Money::symbol(),
        };
    }

    public function isSuggested(): bool
    {
        return $this->suggestedTarget !== null && abs($this->parseInput($this->target) - $this->suggestedTarget) < 0.005;
    }

    public function seasonalLabel(): string
    {
        return $this->period === 'quarter'
            ? 'Ajuster chaque trimestre selon la saisonnalité'
            : 'Ajuster chaque mois selon la saisonnalité';
    }

    public function save(): void
    {
        $this->resetApiError();

        $payload = array_filter([
            'name' => filled($this->name) ? $this->name : null,
            'metric' => $this->metric,
            'visibility' => $this->visibility,
            'kind' => $this->kind,
            'period' => $this->kind === 'recurring' ? $this->period : null,
            'starts_on' => $this->kind === 'one_off' ? $this->startsOn : null,
            'ends_on' => $this->kind === 'one_off' ? $this->endsOn : null,
            'target' => $this->parseInput($this->target),
            'auto_seasonal' => $this->kind === 'recurring' ? $this->autoSeasonal : null,
            'suggestion_level' => $this->isSuggested() ? 'realistic' : null,
            'overrides' => $this->kind === 'recurring'
                ? array_map(fn (array $override) => ['period_start' => $override['period_start'], 'target' => $this->parseInput($override['target'])], $this->overrides)
                : null,
        ], fn ($value) => $value !== null);

        $this->sendApi(
            $this->goalId === null ? 'post' : 'patch',
            $this->goalId === null ? "/shops/{$this->shopId()}/goals" : "/shops/{$this->shopId()}/goals/{$this->goalId}",
            $payload,
            function (?array $saved): void {
                if ($saved !== null) {
                    Dialog::toast($this->goalId === null ? 'Objectif créé' : 'Objectif modifié');
                    $this->back();
                }
            },
            'saving',
        );
    }

    public function render(): View
    {
        return view('native.goal-form', ['metrics' => GoalPresenter::METRICS]);
    }
}
