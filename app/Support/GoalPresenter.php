<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Display rules for a sales goal (GET /shops/{shop}/goals → SalesGoalResource),
 * shared by the Accueil goals card and the Ventes › Objectifs screen.
 */
class GoalPresenter
{
    /** @var array<string, array{label: string, soft: string, fg: string, dot: string}> */
    private const STATUSES = [
        'on_track' => ['label' => 'En bonne voie', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success'],
        'at_risk' => ['label' => 'À risque', 'soft' => 'warning-soft', 'fg' => 'warning-fg', 'dot' => 'warning'],
        'behind' => ['label' => 'En retard', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
        'reached' => ['label' => 'Atteint', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success'],
        'missed' => ['label' => 'Manqué', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
        'upcoming' => ['label' => 'À venir', 'soft' => 'surface-variant', 'fg' => 'ink-muted', 'dot' => 'line-strong'],
    ];

    public const METRICS = [
        'revenue' => 'Chiffre d’affaires',
        'orders' => 'Commandes',
        'average_order_value' => 'Panier moyen',
        'net_margin' => 'Marge nette',
        'new_customers' => 'Nouveaux clients',
        'margin_rate' => 'Taux de marge',
    ];

    /**
     * @param  array<string, mixed>  $goal
     */
    public static function statusKey(array $goal): string
    {
        if ($goal['current_period']['is_upcoming'] ?? false) {
            return 'upcoming';
        }

        return $goal['current_period']['status'] ?? 'on_track';
    }

    /**
     * Theme token names (for `bg-theme-*` / `text-theme-*`) plus the label.
     *
     * @return array{label: string, soft: string, fg: string, dot: string}
     */
    public static function status(string $key): array
    {
        return self::STATUSES[$key] ?? self::STATUSES['on_track'];
    }

    public static function formatValue(string $metric, float|int|string|null $value): string
    {
        if ($value === null) {
            return '—';
        }

        return match ($metric) {
            'orders', 'new_customers' => number_format((float) $value, 0, ',', ' '),
            'margin_rate' => number_format((float) $value, 1, ',', ' ').' %',
            'average_order_value' => Money::format($value),
            default => Money::format($value, 0),
        };
    }

    /**
     * "octobre 2026", "T4 2026", "2026" or "24 – 30/11/2026".
     *
     * @param  array<string, mixed>  $goal
     */
    public static function periodLabel(array $goal): string
    {
        $start = Carbon::parse($goal['current_period']['period_start'] ?? $goal['starts_on'] ?? now());
        $end = Carbon::parse($goal['current_period']['period_end'] ?? $goal['ends_on'] ?? now());

        if (($goal['kind'] ?? 'recurring') === 'one_off') {
            return $start->isSameMonth($end)
                ? $start->format('d').' – '.$end->format('d/m/Y')
                : $start->format('d/m').' – '.$end->format('d/m/Y');
        }

        return match ($goal['period'] ?? 'month') {
            'quarter' => 'T'.$start->quarter.' '.$start->year,
            'year' => (string) $start->year,
            default => $start->locale('fr')->isoFormat('MMMM YYYY'),
        };
    }

    /**
     * Bar geometry as percentages of the track: the realised fill, the
     * dashed projection, and the "expected to date" tick.
     *
     * @param  array<string, mixed>  $goal
     * @return array{actual: int, projected: int, expected: int, percent: int}
     */
    public static function bars(array $goal): array
    {
        $period = $goal['current_period'] ?? [];
        $target = (float) ($period['target'] ?? $goal['target'] ?? 0);
        $ratio = fn ($value): int => $target > 0 && $value !== null
            ? (int) round(min(100, max(0, (float) $value / $target * 100)))
            : 0;

        return [
            'actual' => $ratio($period['actual'] ?? null),
            'projected' => $ratio($period['projected'] ?? null),
            'expected' => $ratio($period['expected_to_date'] ?? null),
            'percent' => (int) round((float) ($period['percent'] ?? 0)),
        ];
    }
}
