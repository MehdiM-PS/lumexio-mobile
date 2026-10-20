<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Services\LumexioApi;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Détail produit: AI stock prediction (days left, order-by date), KPIs,
 * stock history over a chosen period, and the alert threshold / supplier
 * lead time settings (products only — the API has no variant equivalent).
 */
#[Lazy]
class ItemDetail extends NativeComponent
{
    use HandlesApiErrors;
    use LoadsFromCache;

    public const PERIODS = ['week' => 'Semaine', 'prev_week' => 'Sem. N-1', 'month' => 'Mois', 'prev_month' => 'Mois N-1', 'year' => 'Année', 'prev_year' => 'Année N-1'];

    public array $item = [];

    /** [{date, label, quantity, sold}] oldest first. */
    public array $history = [];

    public string $period = 'month';

    public int $waiters = 0;

    public string $thresholdInput = '';

    public string $leadTimeInput = '';

    public bool $thresholdSaved = false;

    public bool $leadTimeSaved = false;

    /** Kept for the existing chart helpers. */
    public array $historyLabels = [];

    public array $historyQuantities = [];

    public function mount(): void
    {
        $this->item = $this->data('item', [
            'type' => $this->param('type'),
            'id' => (int) $this->param('id'),
            'name' => '',
            'reference' => null,
            'quantity' => 0,
            'low_stock_threshold' => 0,
            'supplier_lead_time_days' => 0,
        ]);
        $this->item['type'] ??= $this->param('type');

        $this->thresholdInput = (string) ($this->item['low_stock_threshold'] ?? 0);
        $this->leadTimeInput = (string) ($this->item['supplier_lead_time_days'] ?? 0);

        $this->loadFromCache();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function loadHistory(): void
    {
        $this->bustApiCache();
        $this->load();
    }

    protected function load(): void
    {
        $this->resetApiError();

        $r = $this->callApiMany([
            'subscriptions' => ['/stock-subscriptions'],
            'history' => $this->historyRequest(),
        ] + ($this->item['type'] === 'product' ? ['product' => ['/products/'.$this->item['id']]] : []));

        if ($product = $r['product']['product'] ?? null) {
            $this->item = array_merge($this->item, $product, ['type' => 'product']);
            $this->thresholdInput = (string) ($this->item['low_stock_threshold'] ?? 0);
            $this->leadTimeInput = (string) ($this->item['supplier_lead_time_days'] ?? 0);
        }

        $this->waiters = (int) collect($r['subscriptions']['subscriptions'] ?? [])
            ->filter(fn (array $subscription) => $this->item['type'] === 'variant'
                ? $subscription['product_variant_id'] === $this->item['id']
                : $subscription['product_id'] === $this->item['id'] && $subscription['product_variant_id'] === null)
            ->sum('subscriber_count');

        $this->setHistory($r['history']);
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function historyRequest(): array
    {
        [$start, $end] = $this->periodRange();

        return ['/products/stock-history', [
            'type' => $this->item['type'],
            'id' => $this->item['id'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ]];
    }

    private function loadStockHistory(): void
    {
        $this->setHistory($this->callApiMany(['history' => $this->historyRequest()])['history']);
    }

    private function setHistory(?array $data): void
    {
        $this->history = collect($data['history'] ?? [])
            ->sortBy('date')
            ->map(fn (array $row) => [
                'date' => $row['date'] ?? null,
                'label' => $row['date_formatted'] ?? '',
                'quantity' => $row['quantity'],
                'sold' => (int) ($row['quantity_sold'] ?? 0),
            ])
            ->values()
            ->all();

        $this->historyLabels = array_column($this->history, 'label');
        $this->historyQuantities = array_map(fn (array $row) => $row['quantity'] ?? 0, $this->history);
    }

    /** @return array{0: CarbonInterface, 1: CarbonInterface} */
    private function periodRange(): array
    {
        $today = today();

        return match ($this->period) {
            'week' => [$today->subDays(6), $today],
            'prev_week' => [$today->subDays(13), $today->subDays(7)],
            'prev_month' => [$today->subDays(59), $today->subDays(30)],
            'year' => [$today->subDays(364), $today],
            'prev_year' => [$today->subDays(729), $today->subDays(365)],
            default => [$today->subDays(29), $today],
        };
    }

    public function setPeriod(string $period): void
    {
        $this->period = array_key_exists($period, self::PERIODS) ? $period : 'month';
        $this->resetApiError();
        $this->loadStockHistory();
    }

    public function periodRangeLabel(): string
    {
        [$start, $end] = $this->periodRange();

        return in_array($this->period, ['year', 'prev_year'], true)
            ? $start->locale('fr')->isoFormat('MMM YYYY').' – '.$end->locale('fr')->isoFormat('MMM YYYY')
            : $start->format('d/m').' – '.$end->format('d/m');
    }

    /** 'out' | 'urgent' | 'warning' | 'ok' with its tones. */
    public function status(): array
    {
        $days = $this->item['days_until_stockout'] ?? null;

        return match (true) {
            (int) ($this->item['quantity'] ?? 0) <= 0 => ['key' => 'out', 'label' => 'Rupture', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
            $days !== null && $days <= 7 => ['key' => 'urgent', 'label' => 'Urgent', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
            $days !== null && $days <= 30 => ['key' => 'warning', 'label' => 'Attention', 'soft' => 'warning-soft', 'fg' => 'warning-fg', 'dot' => 'warning'],
            default => ['key' => 'ok', 'label' => 'OK', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success'],
        };
    }

    /** The days-left hero card's lines. */
    public function daysLeft(): array
    {
        $days = $this->item['days_until_stockout'] ?? null;
        $orderBy = filled($this->item['recommended_reorder_date'] ?? null) ? Carbon::parse($this->item['recommended_reorder_date']) : null;

        return [
            'value' => (int) ($this->item['quantity'] ?? 0) <= 0 ? '0' : ($days === null ? '—' : (string) $days),
            'percent' => $days === null ? 100 : (int) min(100, round($days / 30 * 100)),
            'orderBy' => match (true) {
                $this->status()['key'] === 'ok' => 'Aucune commande nécessaire',
                $orderBy === null || $orderBy->lte(today()) => 'Commander maintenant',
                default => 'Commander avant le '.$orderBy->format('d/m'),
            },
            'stockout' => $days === null ? 'Pas de rupture prévue' : 'Rupture le '.today()->addDays($days)->format('d/m'),
            'leadTime' => 'Délai fournisseur '.(int) ($this->item['supplier_lead_time_days'] ?? 0).' j',
        ];
    }

    /** @return list<array{label: string, value: string, hint: string, tone: string}> */
    public function kpis(): array
    {
        $quantity = (int) ($this->item['quantity'] ?? 0);
        $threshold = (int) ($this->item['low_stock_threshold'] ?? 0);

        return [
            ['label' => 'Stock actuel', 'value' => (string) $quantity, 'hint' => '+'.(int) ($this->item['expected_quantity'] ?? 0).' attendu', 'tone' => 'on-surface-variant'],
            ['label' => 'Qté recommandée', 'value' => (string) (int) ($this->item['recommended_reorder_quantity'] ?? 0), 'hint' => 'calcul IA', 'tone' => 'primary-fg'],
            ['label' => 'Seuil alerte', 'value' => (string) $threshold, 'hint' => $quantity <= $threshold ? 'dépassé' : 'respecté', 'tone' => $quantity <= $threshold ? 'danger-fg' : 'success-fg'],
            ['label' => 'Vente moy./mois', 'value' => (string) (int) round((float) ($this->item['average_monthly_sales'] ?? 0)), 'hint' => '6 derniers mois', 'tone' => 'on-surface-variant'],
            ['label' => 'Demande 30 j', 'value' => (string) ($this->item['demand_30d'] ?? '—'), 'hint' => 'prévision IA', 'tone' => 'primary-fg'],
            ['label' => 'Alertes clients', 'value' => (string) $this->waiters, 'hint' => 'en attente', 'tone' => 'info-fg'],
        ];
    }

    /**
     * History as at most 30 bars (later buckets averaged), heights in points
     * over a 110pt track; bars at or under the alert threshold in red.
     *
     * @return list<array{height: int, low: bool}>
     */
    public function bars(): array
    {
        $quantities = array_map(fn (array $row) => (float) ($row['quantity'] ?? 0), $this->history);

        if ($quantities === []) {
            return [];
        }

        $buckets = array_map(fn (array $chunk) => array_sum($chunk) / count($chunk), array_chunk($quantities, (int) ceil(count($quantities) / 30)));
        $max = max(1e-6, ...$buckets);
        $threshold = (int) ($this->item['low_stock_threshold'] ?? 0);

        return array_map(fn (float $value) => [
            'height' => max(3, (int) round($value / $max * 110)),
            'low' => $value <= $threshold,
        ], $buckets);
    }

    /** @return list<array{label: string, value: string, tone: string}> */
    public function historyStats(): array
    {
        $quantities = array_values(array_filter(array_column($this->history, 'quantity'), fn ($value) => $value !== null));

        if ($quantities === []) {
            return [];
        }

        $variation = end($quantities) - $quantities[0];

        return [
            ['label' => 'Variation', 'value' => ($variation >= 0 ? '+' : '−').abs($variation), 'tone' => $variation >= 0 ? 'success-fg' : 'danger-fg'],
            ['label' => 'Stock min', 'value' => (string) min($quantities), 'tone' => 'on-surface'],
            ['label' => 'Stock max', 'value' => (string) max($quantities), 'tone' => 'on-surface'],
            ['label' => 'Stock moy.', 'value' => (string) (int) round(array_sum($quantities) / count($quantities)), 'tone' => 'on-surface'],
            ['label' => 'Total vendu', 'value' => (string) array_sum(array_column($this->history, 'sold')), 'tone' => 'on-surface'],
        ];
    }

    public function saveThreshold(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch(
            '/products/'.$this->item['id'].'/threshold',
            ['threshold' => (int) $this->thresholdInput],
        ));

        if ($data !== null) {
            $this->item['low_stock_threshold'] = $data['product']['low_stock_threshold'];
            $this->thresholdSaved = true;
        } else {
            $this->thresholdInput = (string) $this->item['low_stock_threshold'];
        }
    }

    public function saveLeadTime(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch(
            '/products/'.$this->item['id'].'/lead-time',
            ['supplier_lead_time_days' => (int) $this->leadTimeInput],
        ));

        if ($data !== null) {
            $this->item['supplier_lead_time_days'] = $data['product']['supplier_lead_time_days'];
            $this->leadTimeSaved = true;
        } else {
            $this->leadTimeInput = (string) $this->item['supplier_lead_time_days'];
        }
    }

    public function updatedThresholdInput(): void
    {
        $this->thresholdSaved = false;
    }

    public function updatedLeadTimeInput(): void
    {
        $this->leadTimeSaved = false;
    }

    public function newSupplierOrder(): void
    {
        $isVariant = $this->item['type'] === 'variant';

        $this->navigate('/supplier-orders/create', ['items' => [[
            'product_id' => $isVariant ? null : $this->item['id'],
            'product_variant_id' => $isVariant ? $this->item['id'] : null,
            'name' => $this->item['name'],
            'reference' => $this->item['reference'] ?? '',
            'supplier_reference' => null,
            'stock' => (int) ($this->item['quantity'] ?? 0),
            'quantity' => max(1, (int) ($this->item['recommended_reorder_quantity'] ?? 1)),
            'recommended' => (int) ($this->item['recommended_reorder_quantity'] ?? 0),
            'unit_cost' => (float) ($this->item['wholesale_price'] ?? 0),
        ]]]);
    }

    public function historySeries(): array
    {
        return [['data' => $this->historyQuantities]];
    }

    public function render(): View
    {
        return view('native.item-detail');
    }
}
