<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Support\GoalPresenter;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Ventes › Objectifs: goals split into En cours / À venir / Terminés,
 * suggested goals the shop doesn't track yet, and a per-goal history sheet
 * (GET /shops/{shop}/goals, /goal-suggestions, /goals/{id}/periods).
 */
#[Lazy]
class Goals extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public const VIEWS = ['current' => 'En cours', 'upcoming' => 'À venir', 'finished' => 'Terminés'];

    /** Metrics the API can suggest a monthly target for, in display order. */
    private const SUGGESTABLE = ['revenue', 'orders', 'average_order_value', 'new_customers'];

    /** Ratio metrics are judged at the end of the period, never projected. */
    private const RATIO_METRICS = ['average_order_value', 'margin_rate'];

    public array $goals = [];

    /** Up to two suggested monthly goals: [{metric, target}]. */
    public array $suggestions = [];

    public int $viewIndex = 0;

    public ?int $openGoalId = null;

    public array $history = [];

    /** The goals are being fetched in the background (onResume, after a change). */
    public bool $loading = false;

    /** The open goal's closed periods are being fetched. */
    public bool $loadingHistory = false;

    public bool $creatingSuggestion = false;

    /** The suggested metric whose goal is being created. */
    public ?string $creatingMetric = null;

    public bool $archiving = false;

    public function mount(): void
    {
        $this->loadCurrentUser();
        $this->loadFromCache();
    }

    public function onResume(): void
    {
        $this->load();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function refresh(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->load());
    }

    protected function load(): void
    {
        $this->resetApiError();
        $shopId = LocalState::current()->shop_id;

        if (blank($shopId)) {
            return;
        }

        $this->fetchApi(['goals' => ["/shops/{$shopId}/goals"]], function (array $r) use ($shopId): void {
            $this->goals = $r['goals']['goals'] ?? [];

            $tracked = array_column($this->goals, 'metric');
            $metrics = collect(self::SUGGESTABLE)
                ->reject(fn (string $metric) => in_array($metric, $tracked, true))
                ->take(2);

            if ($metrics->isEmpty()) {
                $this->suggestions = [];

                return;
            }

            $this->fetchApi(
                $metrics->mapWithKeys(fn (string $metric) => [$metric => ["/shops/{$shopId}/goal-suggestions", ['metric' => $metric, 'period' => 'month']]])->all(),
                function (array $suggestions): void {
                    $this->suggestions = collect($suggestions)
                        ->map(fn (?array $response, string $metric) => ['metric' => $metric, 'target' => $response['suggestion']['realistic'] ?? null])
                        ->filter(fn (array $suggestion) => $suggestion['target'] !== null)
                        ->values()
                        ->all();
                },
            );
        });
    }

    public function viewOf(array $goal): string
    {
        $status = GoalPresenter::statusKey($goal);

        return match (true) {
            $status === 'upcoming' => 'upcoming',
            ($goal['kind'] ?? null) === 'one_off' && filled($goal['ends_on'] ?? null) && Carbon::parse($goal['ends_on'])->lt(today()) => 'finished',
            in_array($status, ['reached', 'missed'], true) && ($goal['kind'] ?? null) === 'one_off' => 'finished',
            default => 'current',
        };
    }

    public function setView(int $index): void
    {
        $this->viewIndex = $index;
    }

    /** "En cours 4" style labels for the segmented control. */
    public function viewLabels(): array
    {
        $counts = collect($this->goals)->countBy(fn (array $goal) => $this->viewOf($goal));

        return collect(self::VIEWS)->map(fn (string $label, string $key) => $label.' '.($counts[$key] ?? 0))->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function cards(): array
    {
        $view = array_keys(self::VIEWS)[$this->viewIndex];

        return collect($this->goals)
            ->filter(fn (array $goal) => $this->viewOf($goal) === $view)
            ->map(function (array $goal) {
                $metric = $goal['metric'];
                $period = $goal['current_period'] ?? [];
                $statusKey = GoalPresenter::statusKey($goal);
                $target = $period['target'] ?? $goal['target'];

                return [
                    'id' => $goal['id'],
                    'title' => $goal['name'] ?: GoalPresenter::METRICS[$metric] ?? $metric,
                    'metric' => GoalPresenter::METRICS[$metric] ?? $metric,
                    'period' => GoalPresenter::periodLabel($goal),
                    'shared' => ($goal['visibility'] ?? 'shared') === 'shared',
                    'status' => GoalPresenter::status($statusKey),
                    'upcoming' => $statusKey === 'upcoming'
                        ? 'Commence le '.Carbon::parse($period['period_start'])->format('d/m').' · objectif '.GoalPresenter::formatValue($metric, $target)
                        : null,
                    'bars' => GoalPresenter::bars($goal),
                    'value' => GoalPresenter::formatValue($metric, $period['actual'] ?? null),
                    'target' => GoalPresenter::formatValue($metric, $target),
                    'hints' => $this->hints($goal),
                ];
            })
            ->values()
            ->all();
    }

    /** @return list<string> */
    private function hints(array $goal): array
    {
        $metric = $goal['metric'];
        $period = $goal['current_period'] ?? [];
        $target = (float) ($period['target'] ?? $goal['target'] ?? 0);

        if (in_array($period['status'] ?? null, ['reached', 'missed'], true) && $this->viewOf($goal) === 'finished') {
            $gap = (float) ($period['actual'] ?? 0) - $target;

            return [
                'Période clôturée le '.Carbon::parse($period['period_end'])->format('d/m'),
                $gap >= 0
                    ? 'Objectif dépassé de '.GoalPresenter::formatValue($metric, $gap)
                    : 'Manqué de '.GoalPresenter::formatValue($metric, abs($gap)),
            ];
        }

        if (in_array($metric, self::RATIO_METRICS, true)) {
            return ['Valeur actuelle (ratio, jugé en fin de période)', 'Projection disponible en fin de période'];
        }

        $projected = $period['projected'] ?? null;

        return [
            'Attendu au '.today()->format('d/m').' : '.GoalPresenter::formatValue($metric, $period['expected_to_date'] ?? null),
            $projected === null
                ? 'Projection disponible demain'
                : 'Projection fin de période : '.GoalPresenter::formatValue($metric, $projected).($target > 0 ? ' ('.(int) round($projected / $target * 100).' %)' : ''),
        ];
    }

    /** @return list<array{metric: string, label: string}> */
    public function suggestionRows(): array
    {
        return array_map(fn (array $suggestion) => [
            'metric' => $suggestion['metric'],
            'label' => (GoalPresenter::METRICS[$suggestion['metric']] ?? $suggestion['metric']).' mensuel ≥ '.GoalPresenter::formatValue($suggestion['metric'], $suggestion['target']),
        ], $this->suggestions);
    }

    public function createSuggested(string $metric): void
    {
        $suggestion = collect($this->suggestions)->firstWhere('metric', $metric);
        $shopId = LocalState::current()->shop_id;

        if (! $suggestion || blank($shopId)) {
            return;
        }

        $this->resetApiError();
        $this->creatingMetric = $metric;

        $this->sendApi('post', "/shops/{$shopId}/goals", [
            'metric' => $metric,
            'visibility' => 'shared',
            'kind' => 'recurring',
            'period' => 'month',
            'target' => $suggestion['target'],
            'suggestion_level' => 'realistic',
        ], function (?array $created): void {
            $this->creatingMetric = null;

            if ($created !== null) {
                Dialog::toast('Objectif créé');
                $this->bustApiCache();
                $this->load();
            }
        }, 'creatingSuggestion');
    }

    public function openGoal(int $id): void
    {
        $shopId = LocalState::current()->shop_id;
        $this->openGoalId = $id;
        $this->history = [];

        $this->fetchApi(['periods' => ["/shops/{$shopId}/goals/{$id}/periods"]], function (array $r): void {
            $this->history = $r['periods']['periods'] ?? [];
        }, 'loadingHistory');
    }

    public function closeGoal(): void
    {
        $this->openGoalId = null;
        $this->history = [];
    }

    public function openGoalDetails(): ?array
    {
        $goal = collect($this->goals)->firstWhere('id', $this->openGoalId);

        if (! $goal) {
            return null;
        }

        return [
            'title' => $goal['name'] ?: GoalPresenter::METRICS[$goal['metric']] ?? '',
            'target' => GoalPresenter::formatValue($goal['metric'], $goal['current_period']['target'] ?? $goal['target']),
            'canEdit' => (bool) ($goal['can_edit'] ?? true),
            'rows' => collect($this->history)
                ->filter(fn (array $period) => in_array($period['status'] ?? null, ['reached', 'missed'], true))
                ->sortByDesc('period_start')
                ->take(6)
                ->map(fn (array $period) => [
                    'period' => Carbon::parse($period['period_start'])->locale('fr')->isoFormat('MMM YYYY'),
                    'target' => GoalPresenter::formatValue($goal['metric'], $period['target']),
                    'actual' => GoalPresenter::formatValue($goal['metric'], $period['actual']),
                    'reached' => $period['status'] === 'reached',
                ])
                ->values()
                ->all(),
        ];
    }

    public function archiveGoal(): void
    {
        $shopId = LocalState::current()->shop_id;
        $id = $this->openGoalId;

        $this->resetApiError();

        $this->sendApi('post', "/shops/{$shopId}/goals/{$id}/archive", [], function (?array $archived): void {
            if ($archived !== null) {
                Dialog::toast('Objectif archivé');
                $this->closeGoal();
                $this->bustApiCache();
                $this->load();
            }
        }, 'archiving');
    }

    public function newGoal(): void
    {
        $this->navigate('/sales/goals/create');
    }

    public function editGoal(): void
    {
        $id = $this->openGoalId;
        $this->closeGoal();
        $this->navigate("/sales/goals/{$id}/edit");
    }

    public function render(): View
    {
        return view('native.goals');
    }
}
