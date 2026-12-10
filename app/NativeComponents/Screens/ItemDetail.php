<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * One product or variant: stock, supplier terms and the last 30 days of stock movements
 * (opening, sold, restocked, other outs, closing, supplier receptions), as in the web stock
 * history. Supplier terms are product-wide: a variant shows its product's.
 */
class ItemDetail extends NativeComponent
{
    use HandlesApiErrors;

    /** @var array<string, mixed> */
    public array $item = [];

    /**
     * Days of the period, oldest first.
     *
     * @var list<array<string, mixed>>
     */
    public array $history = [];

    /** @var array<string, int|null>|null */
    public ?array $totals = null;

    public array $historyLabels = [];

    /** @var list<int|null> */
    public array $historyQuantities = [];

    public ?int $selectedBarIndex = null;

    public string $thresholdInput = '';

    /** The product's own lead time; empty to follow the supplier's (or the 15-day default). */
    public string $leadTimeInput = '';

    public string $minOrderQuantityInput = '';

    public string $packSizeInput = '';

    public function mount(): void
    {
        $this->item = $this->data('item', [
            'type' => $this->param('type'),
            'id' => (int) $this->param('id'),
            'name' => '',
            'reference' => null,
            'quantity' => 0,
            'low_stock_threshold' => 0,
        ]);

        $this->fillInputs();
        $this->loadHistory();
    }

    public function loadHistory(): void
    {
        $this->resetApiError();
        $this->selectedBarIndex = null;

        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/products/stock-history', [
            'type' => $this->item['type'],
            'id' => $this->item['id'],
        ]));

        if ($data === null) {
            return;
        }

        $this->history = array_reverse($data['history'] ?? []);
        $this->totals = $data['totals'] ?? null;
        $this->historyLabels = array_column($this->history, 'date_formatted');
        $this->historyQuantities = array_map(fn (array $day): ?int => $day['closing_quantity'] ?? $day['quantity'] ?? null, $this->history);
    }

    public function canEdit(): bool
    {
        return $this->item['type'] === 'product' && LocalState::current()->canEdit('stock');
    }

    public function canOpenSupplierOrders(): bool
    {
        return LocalState::current()->canRead('supplier_orders');
    }

    public function tracksStock(): bool
    {
        return (bool) ($this->item['tracks_stock'] ?? true);
    }

    /**
     * Days with a movement (sale, restock, other out or reception), newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function movementDays(): array
    {
        return collect($this->history)
            ->filter(fn (array $day): bool => ($day['quantity_sold'] ?? 0) > 0
                || ($day['restocked_quantity'] ?? 0) > 0
                || ($day['other_out_quantity'] ?? 0) > 0
                || ($day['receptions'] ?? []) !== [])
            ->reverse()
            ->values()
            ->all();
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
        }

        $this->thresholdInput = (string) $this->item['low_stock_threshold'];
    }

    public function saveLeadTime(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch(
            '/products/'.$this->item['id'].'/lead-time',
            ['supplier_lead_time_days' => $this->nullableInt($this->leadTimeInput)],
        ));

        $this->applyProduct($data['product'] ?? null);
    }

    public function saveOrderTerms(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->patch(
            '/products/'.$this->item['id'].'/order-terms',
            [
                'min_order_quantity' => $this->nullableInt($this->minOrderQuantityInput),
                'pack_size' => $this->nullableInt($this->packSizeInput),
            ],
        ));

        $this->applyProduct($data['product'] ?? null);
    }

    public function barHeight(?int $value): int
    {
        $max = max(array_filter($this->historyQuantities, fn (?int $quantity): bool => $quantity !== null) ?: [1]);

        if ($value === null) {
            return 2;
        }

        return $max > 0 ? max(4, (int) round(($value / $max) * 72)) : 4;
    }

    public function selectBar(int $index): void
    {
        $this->selectedBarIndex = $this->selectedBarIndex === $index ? null : $index;
    }

    public function openReception(string $publicId): void
    {
        $this->navigate('/supplier-orders/'.$publicId);
    }

    public function render(): View
    {
        return view('native.item-detail');
    }

    /**
     * Keeps the supplier-term fields of the product the API returned after an update, and puts
     * the inputs back in step with what was stored (the API normalises 0 and 1 to null).
     *
     * @param  array<string, mixed>|null  $product
     */
    private function applyProduct(?array $product): void
    {
        if ($product !== null) {
            foreach (['supplier_lead_time_days', 'own_supplier_lead_time_days', 'lead_time_follows_supplier', 'min_order_quantity', 'pack_size'] as $field) {
                if (array_key_exists($field, $product)) {
                    $this->item[$field] = $product[$field];
                }
            }
        }

        $this->fillInputs();
    }

    private function fillInputs(): void
    {
        $this->thresholdInput = (string) ($this->item['low_stock_threshold'] ?? 0);
        $this->leadTimeInput = (string) ($this->item['own_supplier_lead_time_days'] ?? '');
        $this->minOrderQuantityInput = (string) ($this->item['min_order_quantity'] ?? '');
        $this->packSizeInput = (string) ($this->item['pack_size'] ?? '');
    }

    private function nullableInt(string $input): ?int
    {
        $trimmed = trim($input);

        return $trimmed === '' ? null : (int) $trimmed;
    }
}
