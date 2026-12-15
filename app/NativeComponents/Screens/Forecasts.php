<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Prévisions: forecast KPIs, the 30-day CA real/forecast curve with its
 * confidence band, upcoming events, the weekday × month seasonality grid,
 * a per-product forecast, and the 30-day forecast per product. Everything
 * comes from GET /forecasts except the seasonality, built from a year of
 * GET /orders/stats daily totals (the web app computes it server-side).
 */
#[Lazy]
class Forecasts extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public const HEATMAP_METRICS = ['revenue' => 'CA / jour', 'basket' => 'Panier moy.', 'orders' => 'Commandes'];

    private const MONTHS = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];

    private const WEEKDAYS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

    private const EVENT_COLORS = ['#E8553A', 'theme:primary', '#1C86B8', '#D03F86', '#7B5FD0'];

    public array $historical = [];

    public array $forecasts = [];

    public array $summary = [];

    public array $topProducts = [];

    public array $events = [];

    /** Daily {date, count, total} for the last 12 months. */
    public array $daily = [];

    public int $heatmapMetric = 0;

    public string $productSearch = '';

    public array $productResults = [];

    public ?int $selectedProductId = null;

    public ?string $selectedProductName = null;

    public array $productHistorical = [];

    public array $productForecasts = [];

    /** The product search or the selected product's forecast is being fetched. */
    public bool $loadingProduct = false;

    public function mount(): void
    {
        $this->loadFromCache();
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

        $this->fetchApi([
            'me' => ['/auth/me'],
            'forecasts' => ['/forecasts'],
            'daily' => ['/orders/stats', [
                'start_date' => today()->subYear()->toDateString(),
                'end_date' => today()->toDateString(),
            ]],
        ] + ($this->selectedProductId !== null ? ['product' => $this->productForecastRequest()] : []), function (array $r): void {
            $this->currentUser = $r['me']['user'] ?? $this->currentUser;
            $data = $r['forecasts'];
            $this->historical = $data['historical'] ?? [];
            $this->forecasts = $data['forecasts'] ?? [];
            $this->summary = $data['summary'] ?? [];
            $this->topProducts = array_slice($data['top_product_forecasts'] ?? [], 0, 5);
            $this->events = array_slice($data['upcoming_events'] ?? [], 0, 6);
            $this->daily = $r['daily']['stats']['daily_breakdown'] ?? [];

            if (array_key_exists('product', $r)) {
                $this->setProductForecast($r['product']);

                return;
            }

            if ($first = $this->topProducts[0] ?? null) {
                $this->selectedProductId = (int) $first['product_id'];
                $this->selectedProductName = $first['name'];
            }
            $this->loadProductForecast();
        });
    }

    /** @return array{0: string, 1: array<string, int>} */
    private function productForecastRequest(): array
    {
        return ['/forecasts', ['product_id' => $this->selectedProductId]];
    }

    private function setProductForecast(?array $data): void
    {
        $this->productHistorical = $data['historical'] ?? [];
        $this->productForecasts = $data['forecasts'] ?? [];
    }

    private function loadProductForecast(): void
    {
        if ($this->selectedProductId === null) {
            return;
        }

        $this->fetchApi(
            ['product' => $this->productForecastRequest()],
            fn (array $r) => $this->setProductForecast($r['product']),
            'loadingProduct',
        );
    }

    public function updatedProductSearch(): void
    {
        if (mb_strlen(trim($this->productSearch)) < 2) {
            $this->productResults = [];

            return;
        }

        $this->fetchApi(['products' => ['/products', ['search' => $this->productSearch, 'per_page' => 6]]], function (array $r): void {
            $this->productResults = array_map(
                fn (array $product) => ['id' => $product['id'], 'name' => $product['name']],
                $r['products']['products'] ?? [],
            );
        }, 'loadingProduct');
    }

    public function selectProduct(int $productId): void
    {
        $this->selectedProductId = $productId;
        $this->selectedProductName = collect($this->productResults)->firstWhere('id', $productId)['name'] ?? $this->selectedProductName;
        $this->productResults = [];
        $this->productSearch = '';
        $this->loadProductForecast();
    }

    public function setHeatmapMetric(int $index): void
    {
        $this->heatmapMetric = $index;
    }

    public function confidence(): int
    {
        return (int) ($this->summary['confidence'] ?? 0);
    }

    /** @return list<array<string, string>> */
    public function kpis(): array
    {
        return [
            ['label' => 'Prévision 7 j', 'value' => Money::format($this->summary['forecast_7d'] ?? 0, 0), 'hint' => 'vs '.Money::format($this->summary['historical_7d'] ?? 0, 0).' (7 j passés)'],
            ['label' => 'Prévision 30 j', 'value' => Money::format($this->summary['forecast_30d'] ?? 0, 0), 'hint' => 'vs '.Money::format($this->summary['historical_30d'] ?? 0, 0).' (30 j passés)'],
        ];
    }

    /** @return array{label: string, tone: string, up: bool|null} */
    public function trend(): array
    {
        return match ($this->summary['trend'] ?? 'stable') {
            'up' => ['label' => 'En hausse', 'tone' => 'success', 'up' => true],
            'down' => ['label' => 'En baisse', 'tone' => 'danger', 'up' => false],
            default => ['label' => 'Stable', 'tone' => 'primary', 'up' => null],
        };
    }

    /**
     * The real/forecast curve: 30 days of history then the forecast, the
     * two series sharing today's point so they join, plus a confidence band
     * of ±(100 − confidence) % around each forecast day.
     *
     * @return array{labels: list<string>, series: list<array<string, mixed>>, today: int|null}
     */
    public function revenueChart(): array
    {
        return $this->buildChart($this->historical, $this->forecasts, 30, 30);
    }

    public function productChart(): array
    {
        return $this->buildChart($this->productHistorical, $this->productForecasts, 30, 30);
    }

    private function buildChart(array $historical, array $forecasts, int $pastDays, int $futureDays): array
    {
        $rows = collect($historical)->sortBy('date')->slice(-$pastDays)
            ->map(fn (array $row) => ['date' => $row['date'], 'value' => (float) $row['revenue'], 'forecast' => false, 'confidence' => null])
            ->concat(collect($forecasts)->sortBy('forecast_date')->take($futureDays)
                ->map(fn (array $row) => ['date' => $row['forecast_date'], 'value' => (float) $row['predicted_revenue'], 'forecast' => true, 'confidence' => (int) $row['confidence_score']]))
            ->values();

        $join = $rows->search(fn (array $row) => $row['forecast']);
        $today = $rows->search(fn (array $row) => $row['date'] === today()->toDateString());
        $today = $today === false ? ($join === false ? null : max(0, $join - 1)) : $today;
        $spread = fn (array $row) => $row['value'] * (1 - ($row['confidence'] ?? 100) / 100);

        return [
            'labels' => $rows->map(fn (array $row) => Carbon::parse($row['date'])->format('d/m'))->all(),
            'today' => $today,
            'series' => [
                ['name' => 'CA réel', 'color' => 'theme:chart', 'data' => $rows->map(fn (array $row) => $row['forecast'] ? null : $row['value'])->all()],
                [
                    'name' => 'CA prévu',
                    'color' => 'theme:warning',
                    'dashed' => true,
                    'bandColor' => 'theme:band',
                    'data' => $rows->map(fn (array $row, int $i) => $row['forecast'] || ($join !== false && $i === $join - 1) ? $row['value'] : null)->all(),
                    'low' => $rows->map(fn (array $row) => $row['forecast'] ? max(0, $row['value'] - $spread($row)) : null)->all(),
                    'high' => $rows->map(fn (array $row) => $row['forecast'] ? $row['value'] + $spread($row) : null)->all(),
                    'notes' => $rows->map(fn (array $row) => $row['forecast'] ? "confiance {$row['confidence']} %" : null)->all(),
                ],
            ],
        ];
    }

    /** @return list<array{month: string, day: string, name: string, when: string, color: string}> */
    public function eventCards(): array
    {
        return array_map(function (array $event, int $i) {
            $date = Carbon::parse($event['start_date']);
            $days = (int) today()->diffInDays($date, false);

            return [
                'month' => mb_strtoupper($date->locale('fr')->isoFormat('MMM')),
                'day' => $date->format('j'),
                'name' => $event['name'],
                'when' => match (true) {
                    $days <= 0 => 'en cours',
                    $days === 1 => 'demain',
                    default => "dans {$days} jours",
                },
                'color' => self::EVENT_COLORS[$i % count(self::EVENT_COLORS)],
            ];
        }, $this->events, array_keys($this->events));
    }

    /**
     * Weekday × month grid, each cell a heat level 1–5 for the selected
     * metric — average daily CA / orders, or the cell's average basket.
     *
     * @return array{months: list<string>, rows: list<array{day: string, cells: list<int>}>}
     */
    public function heatmap(): array
    {
        $cells = [];
        foreach ($this->daily as $day) {
            $date = Carbon::parse($day['date']);
            $cell = &$cells[$date->dayOfWeekIso - 1][$date->month];
            $cell['total'] = ($cell['total'] ?? 0) + (float) $day['total'];
            $cell['count'] = ($cell['count'] ?? 0) + (int) $day['count'];
            unset($cell);
        }

        $calendarDays = [];
        for ($day = today()->subYear(); $day->lte(today()); $day = $day->addDay()) {
            $calendarDays[$day->dayOfWeekIso - 1][$day->month] = ($calendarDays[$day->dayOfWeekIso - 1][$day->month] ?? 0) + 1;
        }

        $metric = array_keys(self::HEATMAP_METRICS)[$this->heatmapMetric];
        $values = [];
        foreach (range(0, 6) as $dow) {
            foreach (range(1, 12) as $month) {
                $cell = $cells[$dow][$month] ?? ['total' => 0, 'count' => 0];
                $days = max(1, $calendarDays[$dow][$month] ?? 1);
                $values[$dow][$month] = match ($metric) {
                    'orders' => $cell['count'] / $days,
                    'basket' => $cell['count'] > 0 ? $cell['total'] / $cell['count'] : 0,
                    default => $cell['total'] / $days,
                };
            }
        }

        $max = max(1e-6, ...array_merge(...array_map('array_values', $values)));

        return [
            'months' => self::MONTHS,
            'rows' => array_map(fn (int $dow) => [
                'day' => self::WEEKDAYS[$dow],
                'cells' => array_map(fn (int $month) => max(1, min(5, (int) ceil($values[$dow][$month] / $max * 5))), range(1, 12)),
            ], range(0, 6)),
        ];
    }

    public function heatmapHint(): string
    {
        return $this->heatmapMetric === 2 ? 'valeurs en commandes par jour' : 'valeurs en '.Money::symbol().' HT';
    }

    /** @return list<array{id: int, name: string, quantity: string, revenue: string}> */
    public function productRows(): array
    {
        return array_map(fn (array $product) => [
            'id' => (int) $product['product_id'],
            'name' => (string) $product['name'],
            'quantity' => number_format((float) $product['total_quantity'], 0, ',', ' ').' u.',
            'revenue' => Money::format($product['total_revenue'], 0),
        ], $this->topProducts);
    }

    public function render(): View
    {
        return view('native.forecasts');
    }
}
