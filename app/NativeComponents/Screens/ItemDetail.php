<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\LoadsFromCache;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Détail produit: AI stock prediction (days left, order-by date), KPIs,
 * stock history over a chosen period with its movements and supplier
 * receptions, and the alert threshold, supplier lead time and order terms
 * (products only: variants follow their product).
 */
#[Lazy]
class ItemDetail extends NativeComponent
{
    use HandlesApiErrors;
    use LoadsFromCache;

    public const PERIODS = ['week' => 'Semaine', 'prev_week' => 'Sem. N-1', 'month' => 'Mois', 'prev_month' => 'Mois N-1', 'year' => 'Année', 'prev_year' => 'Année N-1'];

    public array $item = [];

    /** [{date, label, quantity, sold, restocked, other_out, receptions}] oldest first. */
    public array $history = [];

    /** Period totals: quantity_sold, restocked_quantity, other_out_quantity, variation… */
    public array $historyTotals = [];

    public string $minOrderQuantityInput = '';

    public string $packSizeInput = '';

    public bool $orderTermsSaved = false;

    public string $period = 'month';

    public int $waiters = 0;

    public string $thresholdInput = '';

    public string $leadTimeInput = '';

    public bool $thresholdSaved = false;

    public bool $leadTimeSaved = false;

    /** The period's stock history is being fetched. */
    public bool $loadingHistory = false;

    public bool $savingThreshold = false;

    public bool $savingLeadTime = false;

    public bool $savingOrderTerms = false;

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

        $this->fillSettingInputs();

        $this->loadFromCache();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function loadHistory(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->load());
    }

    protected function load(): void
    {
        $this->resetApiError();

        $this->fetchApi([
            'subscriptions' => ['/stock-subscriptions'],
            'history' => $this->historyRequest(),
        ] + ($this->item['type'] === 'product' ? ['product' => ['/products/'.$this->item['id']]] : []), function (array $r): void {
            if ($product = $r['product']['product'] ?? null) {
                $this->item = array_merge($this->item, $product, ['type' => 'product']);
                $this->fillSettingInputs();
            }

            $this->waiters = (int) collect($r['subscriptions']['subscriptions'] ?? [])
                ->filter(fn (array $subscription) => $this->item['type'] === 'variant'
                    ? $subscription['product_variant_id'] === $this->item['id']
                    : $subscription['product_id'] === $this->item['id'] && $subscription['product_variant_id'] === null)
                ->sum('subscriber_count');

            $this->setHistory($r['history']);
        }, 'loadingHistory');
    }

    /**
     * The lead time field holds the product's own lead time: empty when it follows its
     * supplier (or the 15-day default), as on the web.
     */
    private function fillSettingInputs(): void
    {
        $ownLeadTime = array_key_exists('own_supplier_lead_time_days', $this->item)
            ? $this->item['own_supplier_lead_time_days']
            : ($this->item['supplier_lead_time_days'] ?? null);

        $this->thresholdInput = (string) ($this->item['low_stock_threshold'] ?? 0);
        $this->leadTimeInput = $ownLeadTime ? (string) $ownLeadTime : '';
        $this->minOrderQuantityInput = (string) ($this->item['min_order_quantity'] ?? '');
        $this->packSizeInput = (string) ($this->item['pack_size'] ?? '');
    }

    /** Whether the member's role may change the stock settings. */
    public function canEdit(): bool
    {
        return LocalState::current()->canEdit('stock');
    }

    public function tracksStock(): bool
    {
        return ($this->item['tracks_stock'] ?? true) !== false;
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
        $this->fetchApi(['history' => $this->historyRequest()], fn (array $r) => $this->setHistory($r['history']), 'loadingHistory');
    }

    private function setHistory(?array $data): void
    {
        $this->history = collect($data['history'] ?? [])
            ->sortBy('date')
            ->map(fn (array $row) => [
                'date' => $row['date'] ?? null,
                'label' => $row['date_formatted'] ?? '',
                'quantity' => $row['closing_quantity'] ?? $row['quantity'] ?? null,
                'sold' => (int) ($row['quantity_sold'] ?? 0),
                'restocked' => $row['restocked_quantity'] ?? null,
                'other_out' => $row['other_out_quantity'] ?? null,
                'receptions' => $row['receptions'] ?? [],
            ])
            ->values()
            ->all();
        $this->historyTotals = $data['totals'] ?? [];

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
            'leadTime' => 'Délai fournisseur '.(int) ($this->item['supplier_lead_time_days'] ?? 0).' j'
                .(($this->item['lead_time_follows_supplier'] ?? false) ? ' (fournisseur)' : ''),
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

        $variation = $this->historyTotals['variation'] ?? (end($quantities) - $quantities[0]);

        return [
            ['label' => 'Variation', 'value' => ($variation >= 0 ? '+' : '−').abs($variation), 'tone' => $variation >= 0 ? 'success-fg' : 'danger-fg'],
            ['label' => 'Stock min', 'value' => (string) min($quantities), 'tone' => 'on-surface'],
            ['label' => 'Stock max', 'value' => (string) max($quantities), 'tone' => 'on-surface'],
            ['label' => 'Stock moy.', 'value' => (string) (int) round(array_sum($quantities) / count($quantities)), 'tone' => 'on-surface'],
        ];
    }

    /**
     * Where the period's stock went: units sold, restocked and gone out otherwise
     * (inventory corrections, breakage…), from the API's net daily movements.
     *
     * @return list<array{key: string, label: string, value: string, tone: string}>
     */
    public function movementStats(): array
    {
        if ($this->historyTotals === []) {
            return [];
        }

        return [
            ['key' => 'sold', 'label' => 'Vendus', 'value' => '−'.(int) ($this->historyTotals['quantity_sold'] ?? 0), 'tone' => 'on-surface'],
            ['key' => 'restocked', 'label' => 'Réassorts', 'value' => '+'.(int) ($this->historyTotals['restocked_quantity'] ?? 0), 'tone' => 'success-fg'],
            ['key' => 'other-out', 'label' => 'Autres sorties', 'value' => '−'.(int) ($this->historyTotals['other_out_quantity'] ?? 0), 'tone' => 'warning-fg'],
        ];
    }

    /**
     * Supplier orders received during the period, newest first.
     *
     * @return list<array{public_id: string, reference: string, label: string}>
     */
    public function receptions(): array
    {
        return collect($this->history)
            ->reverse()
            ->flatMap(fn (array $row) => collect($row['receptions'])->map(fn (array $reception) => [
                'public_id' => $reception['public_id'],
                'reference' => $reception['reference'],
                'label' => $row['label'],
            ]))
            ->unique('public_id')
            ->values()
            ->all();
    }

    public function openReception(string $publicId): void
    {
        $this->navigate('/supplier-orders/'.$publicId);
    }

    public function saveThreshold(): void
    {
        $this->resetApiError();

        $this->sendApi('patch', '/products/'.$this->item['id'].'/threshold', ['threshold' => (int) $this->thresholdInput], function (?array $data): void {
            if ($data !== null) {
                $this->item['low_stock_threshold'] = $data['product']['low_stock_threshold'];
                $this->thresholdSaved = true;
            } else {
                $this->thresholdInput = (string) $this->item['low_stock_threshold'];
            }
        }, 'savingThreshold');
    }

    public function saveLeadTime(): void
    {
        $this->resetApiError();

        $this->sendApi('patch', '/products/'.$this->item['id'].'/lead-time', [
            'supplier_lead_time_days' => filled($this->leadTimeInput) ? (int) $this->leadTimeInput : null,
        ], function (?array $data): void {
            if ($data !== null) {
                $this->item = array_merge($this->item, $data['product'] ?? []);
                $this->leadTimeSaved = true;
            }

            $this->fillSettingInputs();
        }, 'savingLeadTime');
    }

    /** Minimum order quantity and pack size; an empty field clears it. */
    public function saveOrderTerms(): void
    {
        $this->resetApiError();

        $this->sendApi('patch', '/products/'.$this->item['id'].'/order-terms', [
            'min_order_quantity' => filled($this->minOrderQuantityInput) ? (int) $this->minOrderQuantityInput : null,
            'pack_size' => filled($this->packSizeInput) ? (int) $this->packSizeInput : null,
        ], function (?array $data): void {
            if ($data !== null) {
                $this->item = array_merge($this->item, $data['product'] ?? []);
                $this->orderTermsSaved = true;
            }

            $this->fillSettingInputs();
        }, 'savingOrderTerms');
    }

    public function updatedMinOrderQuantityInput(): void
    {
        $this->orderTermsSaved = false;
    }

    public function updatedPackSizeInput(): void
    {
        $this->orderTermsSaved = false;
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
