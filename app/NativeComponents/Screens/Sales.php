<?php

namespace App\NativeComponents\Screens;

use App\Exceptions\Api\AccessDeniedApiException;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Services\LumexioApi;
use App\Support\Money;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Ventes › CA & ventes: period KPIs with their comparison, CA/marge curve,
 * panier moyen bars, CA par catégorie per week, top produits and the
 * customer segmentation — everything from GET /revenue except the segment
 * counts (GET /segments/stats).
 */
#[Lazy]
class Sales extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    /** Mockup's period control: last 7 days, last 30 days, this month, this year. */
    public const PERIODS = ['week' => '7 j', 'days30' => '30 j', 'month' => 'Ce mois', 'year' => 'Année'];

    /** Fixed category colors, as in the mockup (identical in both themes). */
    public const CATEGORY_COLORS = ['#6F8A14', '#1C86B8', '#E8553A', '#7B5FD0'];

    /** @var array<string, array{label: string, color: string}> */
    public const SEGMENTS = [
        'vip' => ['label' => 'VIP', 'color' => '#6F8A14'],
        'loyal' => ['label' => 'Fidèles', 'color' => '#1C86B8'],
        'potential' => ['label' => 'Potentiels', 'color' => '#7B5FD0'],
        'new' => ['label' => 'Nouveaux', 'color' => '#B8860B'],
        'at_risk' => ['label' => 'À risque', 'color' => '#E8553A'],
        'lost' => ['label' => 'Perdus', 'color' => '#D03F86'],
        'inactive' => ['label' => 'Inactifs', 'color' => '#9C9786'],
    ];

    public string $salesPeriod = 'days30';

    public bool $compareEnabled = false;

    public array $metrics = [
        'current' => ['revenue' => 0, 'orders' => 0, 'avg_order' => 0, 'new_customers' => 0],
        'previous' => ['revenue' => 0, 'orders' => 0, 'avg_order' => 0, 'new_customers' => 0],
        'changes' => ['revenue' => 0, 'orders' => 0, 'avg_order' => 0, 'new_customers' => 0],
    ];

    public array $topProducts = [];

    public array $categoryBreakdown = [];

    /** Daily CA per category: {labels: ['d/m'…], datasets: [{label, data}]}. */
    public array $categoryChart = ['labels' => [], 'datasets' => []];

    public array $revenueChart = ['labels' => [], 'revenue' => [], 'margin' => []];

    public array $basketChart = ['labels' => [], 'avgCart' => [], 'groupBy' => 'daily'];

    /** GET /segments/stats — [{name, customers_count}]; null when the plan excludes segments. */
    public ?array $segments = [];

    public function mount(): void
    {
        $this->loadFromCache();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function refresh(): void
    {
        $this->bustApiCache();
        $this->load();
    }

    protected function load(): void
    {
        $this->resetApiError();

        $r = app(LumexioApi::class)->getMany([
            'me' => ['/auth/me'],
            'revenue' => ['/revenue', $this->periodQuery()],
            'segments' => ['/segments/stats'],
        ]);
        // Segments are a paid feature: a plan without them shows no card, not an error.
        if ($r['segments'] instanceof AccessDeniedApiException) {
            $r['segments'] = ['segments' => null];
        }
        ['me' => $me, 'revenue' => $data, 'segments' => $segments] = array_map(
            fn ($result) => $result instanceof \Throwable ? $this->handleApiException($result) : $result,
            $r,
        );

        $this->currentUser = $me['user'] ?? $this->currentUser;
        $this->metrics = $data['metrics'] ?? $this->metrics;
        $this->topProducts = array_slice($data['top_products'] ?? [], 0, 5);
        $this->categoryBreakdown = $data['charts']['category_breakdown'] ?? [];
        $this->categoryChart = $data['charts']['category'] ?? ['labels' => [], 'datasets' => []];
        $this->revenueChart = $data['charts']['revenue_margin'] ?? ['labels' => [], 'revenue' => [], 'margin' => []];
        $this->basketChart = $data['charts']['avg_cart'] ?? ['labels' => [], 'avgCart' => [], 'groupBy' => 'daily'];
        $this->segments = $segments === null ? [] : $segments['segments'];
    }

    /** The 7 j / 30 j periods are rolling windows, sent as a custom range. */
    private function periodQuery(): array
    {
        return match ($this->salesPeriod) {
            'week', 'days30' => [
                'period' => 'custom',
                'start_date' => today()->subDays($this->salesPeriod === 'week' ? 6 : 29)->toDateString(),
                'end_date' => today()->toDateString(),
            ],
            default => ['period' => $this->salesPeriod],
        };
    }

    public function setSalesPeriod(int $index): void
    {
        $this->salesPeriod = array_keys(self::PERIODS)[$index] ?? 'days30';
        $this->load();
    }

    public function toggleCompare(): void
    {
        $this->compareEnabled = ! $this->compareEnabled;
    }

    public function periodIndex(): int
    {
        return (int) array_search($this->salesPeriod, array_keys(self::PERIODS), true);
    }

    /** Short name of the period ("30 j", "octobre") used in the comparison title. */
    public function periodName(): string
    {
        return match ($this->salesPeriod) {
            'month' => today()->locale('fr')->isoFormat('MMMM'),
            'year' => (string) today()->year,
            default => self::PERIODS[$this->salesPeriod],
        };
    }

    /** "vs 30 j préc.", "vs septembre", "vs 2025". */
    public function previousPeriodName(): string
    {
        return match ($this->salesPeriod) {
            'week' => '7 j préc.',
            'month' => today()->subMonthNoOverflow()->locale('fr')->isoFormat('MMMM'),
            'year' => (string) (today()->year - 1),
            default => '30 j préc.',
        };
    }

    /** "20 sept. – 19 oct. 2026", "1er – 19 oct. 2026". */
    public function salesDateRangeLabel(): string
    {
        $end = today();
        $start = match ($this->salesPeriod) {
            'week' => $end->copy()->subDays(6),
            'month' => $end->copy()->startOfMonth(),
            'year' => $end->copy()->startOfYear(),
            default => $end->copy()->subDays(29),
        };

        $day = fn (CarbonInterface $date) => $date->day === 1 ? '1er' : (string) $date->day;
        $month = fn (CarbonInterface $date) => $date->locale('fr')->isoFormat('MMM');

        if ($start->isSameMonth($end)) {
            return $day($start).' – '.$day($end).' '.$month($end).' '.$end->year;
        }

        return $day($start).' '.$month($start).($start->isSameYear($end) ? '' : ' '.$start->year)
            .' – '.$day($end).' '.$month($end).' '.$end->year;
    }

    /**
     * KPI tiles and comparison rows, in the mockup's order.
     *
     * @return list<array{label: string, short: string, current: string, previous: string, change: float}>
     */
    public function kpis(): array
    {
        $current = $this->metrics['current'] ?? [];
        $previous = $this->metrics['previous'] ?? [];
        $changes = $this->metrics['changes'] ?? [];
        $count = fn ($value) => number_format((float) $value, 0, ',', ' ');

        return [
            ['label' => 'Chiffre d’affaires', 'short' => 'CA', 'current' => Money::format($current['revenue'] ?? 0, 0), 'previous' => Money::format($previous['revenue'] ?? 0, 0), 'change' => (float) ($changes['revenue'] ?? 0)],
            ['label' => 'Commandes', 'short' => 'Commandes', 'current' => $count($current['orders'] ?? 0), 'previous' => $count($previous['orders'] ?? 0), 'change' => (float) ($changes['orders'] ?? 0)],
            ['label' => 'Panier moyen', 'short' => 'Panier moyen', 'current' => Money::format($current['avg_order'] ?? 0), 'previous' => Money::format($previous['avg_order'] ?? 0), 'change' => (float) ($changes['avg_order'] ?? 0)],
            ['label' => 'Nouveaux clients', 'short' => 'Nvx clients', 'current' => $count($current['new_customers'] ?? 0), 'previous' => $count($previous['new_customers'] ?? 0), 'change' => (float) ($changes['new_customers'] ?? 0)],
        ];
    }

    public function formatChange(float $change): string
    {
        return ($change >= 0 ? '+' : '−').number_format(abs($change), 1, ',', ' ').' %';
    }

    /** @return list<array{name: string, data: list<float>, fill?: bool, color?: string}> */
    public function revenueSeries(): array
    {
        return [
            ['name' => 'CA', 'data' => array_map('floatval', $this->revenueChart['revenue'] ?? []), 'fill' => true, 'color' => 'theme:chart'],
            ['name' => 'Marge nette', 'data' => array_map('floatval', $this->revenueChart['margin'] ?? []), 'color' => '#1C86B8'],
        ];
    }

    /**
     * Panier moyen as at most 16 bars (averaged buckets), heights in points
     * over a 90pt track; the latest bucket is drawn in the chart color.
     *
     * @return list<array{height: int, latest: bool}>
     */
    public function basketBars(): array
    {
        $values = array_map('floatval', $this->basketChart['avgCart'] ?? []);

        if ($values === []) {
            return [];
        }

        $buckets = array_map(
            fn (array $chunk) => array_sum($chunk) / count($chunk),
            array_chunk($values, (int) ceil(count($values) / 16))
        );
        $min = min($buckets);
        $span = max(1e-6, max($buckets) - $min);
        $last = count($buckets) - 1;

        return array_map(fn (float $value, int $i) => [
            'height' => (int) round(20 + ($value - $min) / $span * 70),
            'latest' => $i === $last,
        ], $buckets, array_keys($buckets));
    }

    public function basketViewLabel(): string
    {
        return ($this->basketChart['groupBy'] ?? 'daily') === 'monthly' ? 'Vue mensuelle' : 'Vue quotidienne';
    }

    /**
     * CA par catégorie stacked per ISO week (last 6), for the 4 biggest
     * categories — heights in points over a 120pt track.
     *
     * @return list<array{label: string, height: int, parts: list<array{color: string, height: int}>}>
     */
    public function categoryWeeks(): array
    {
        $labels = $this->categoryChart['labels'] ?? [];
        $datasets = array_slice($this->categoryChart['datasets'] ?? [], 0, 4);

        if ($labels === [] || $datasets === []) {
            return [];
        }

        $year = today()->year;
        $weeks = [];
        foreach ($labels as $i => $label) {
            $date = Carbon::createFromFormat('d/m/Y', $label.'/'.$year);
            if ($date->isFuture()) {
                $date->subYear();
            }
            $week = 'S'.$date->isoWeek();
            foreach ($datasets as $c => $dataset) {
                $weeks[$week][$c] = ($weeks[$week][$c] ?? 0) + (float) ($dataset['data'][$i] ?? 0);
            }
        }

        $weeks = array_slice($weeks, -6, null, true);
        $max = max(1e-6, ...array_values(array_map('array_sum', $weeks)));

        return collect($weeks)->map(function (array $totals, string $week) use ($max) {
            $height = (int) round(array_sum($totals) / $max * 120);

            return [
                'label' => $week,
                'height' => max(4, $height),
                'parts' => collect($totals)->map(fn (float $value, int $c) => [
                    'color' => self::CATEGORY_COLORS[$c],
                    'height' => array_sum($totals) > 0 ? max(1, (int) round($value / array_sum($totals) * $height)) : 0,
                ])->reverse()->values()->all(),
            ];
        })->values()->all();
    }

    /** @return list<array{name: string, amount: string, color: string}> */
    public function categoryLegend(): array
    {
        return collect(array_slice($this->categoryBreakdown, 0, 4))
            ->values()
            ->map(fn (array $category, int $i) => [
                'name' => (string) ($category['label'] ?? ''),
                'amount' => Money::format($category['amount'] ?? 0, 0),
                'color' => self::CATEGORY_COLORS[$i],
            ])
            ->all();
    }

    /** @return list<array{id: ?int, name: string, revenue: string, sold: string, percent: int}> */
    public function topProductRows(): array
    {
        $best = max(1e-6, (float) ($this->topProducts[0]['revenue'] ?? 0));

        return array_map(fn (array $product) => [
            'id' => $product['product_id'] ?? null,
            'name' => (string) ($product['name'] ?? ''),
            'revenue' => Money::format($product['revenue'] ?? 0, 0),
            'sold' => number_format((float) ($product['sales'] ?? 0), 0, ',', ' ').' vendus',
            'percent' => (int) round((float) ($product['revenue'] ?? 0) / $best * 100),
        ], $this->topProducts);
    }

    /** @return list<array{label: string, count: string, color: string, percent: float}> */
    public function segmentRows(): array
    {
        $counts = collect($this->segments)->pluck('customers_count', 'name');
        $total = max(1, (int) $counts->sum());

        return collect(self::SEGMENTS)
            ->map(fn (array $segment, string $key) => [
                'label' => $segment['label'],
                'count' => number_format((int) ($counts[$key] ?? 0), 0, ',', ' '),
                'color' => $segment['color'],
                'percent' => round((int) ($counts[$key] ?? 0) / $total * 100, 1),
            ])
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('native.sales');
    }
}
