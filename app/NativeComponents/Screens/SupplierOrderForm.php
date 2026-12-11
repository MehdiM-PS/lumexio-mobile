<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use App\Support\Money;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Nouvelle commande fournisseur / Modifier: name, supplier (with inline
 * supplier creation), expected delivery, notes and product lines. Saves a
 * draft (POST, or PATCH when editing). Réappro hands over prefilled lines
 * through navigation data.
 */
class SupplierOrderForm extends NativeComponent
{
    use HandlesApiErrors;

    private const NO_SUPPLIER = '— Sélectionner —';

    public ?string $orderId = null;

    public string $name = '';

    public string $supplierName = self::NO_SUPPLIER;

    public string $expectedDeliveryDate = '';

    public string $notes = '';

    public string $search = '';

    public array $results = [];

    /** [{product_id, product_variant_id, name, reference, supplier_reference, stock, quantity, recommended, unit_cost}] */
    public array $items = [];

    public array $suppliers = [];

    public bool $supplierSheetOpen = false;

    public string $newSupplierName = '';

    public string $newSupplierEmail = '';

    public string $newSupplierPhone = '';

    public bool $saving = false;

    public function mount(): void
    {
        $this->orderId = $this->param('id');
        $this->expectedDeliveryDate = today()->addWeek()->toDateString();
        $this->loadSuppliers();

        if ($this->orderId !== null) {
            $this->loadOrder();

            return;
        }

        $this->items = $this->data('items', []);
        $supplierId = $this->data('supplier_id');
        if ($supplierId !== null) {
            $this->supplierName = collect($this->suppliers)->firstWhere('id', (int) $supplierId)['name'] ?? self::NO_SUPPLIER;
        }
    }

    private function loadSuppliers(): void
    {
        $this->suppliers = $this->callApi(fn () => app(LumexioApi::class)->get('/suppliers', ['per_page' => 100, 'sort_by' => 'name']))['suppliers']['data'] ?? [];
    }

    private function loadOrder(): void
    {
        $order = $this->callApi(fn () => app(LumexioApi::class)->get('/supplier-orders/'.$this->orderId))['order'] ?? null;

        if (! $order) {
            return;
        }

        $this->name = (string) ($order['name'] ?? '');
        $this->supplierName = $order['supplier']['name'] ?? self::NO_SUPPLIER;
        $this->expectedDeliveryDate = (string) ($order['expected_delivery_date'] ?? $this->expectedDeliveryDate);
        $this->notes = (string) ($order['notes'] ?? '');
        $this->items = array_map(fn (array $item) => [
            'product_id' => $item['product_id'],
            'product_variant_id' => $item['product_variant_id'],
            'name' => collect([$item['product_name'] ?? null, $item['variant_name'] ?? null])->filter()->implode(' — '),
            'reference' => $item['variant_reference'] ?? $item['product_reference'] ?? '',
            'supplier_reference' => $item['supplier_reference'],
            'stock' => null,
            'quantity' => (int) $item['quantity'],
            'recommended' => 0,
            'unit_cost' => (float) $item['unit_cost'],
        ], $order['items'] ?? []);
    }

    /** @return list<string> */
    public function supplierOptions(): array
    {
        return [self::NO_SUPPLIER, ...array_column($this->suppliers, 'name')];
    }

    private function supplierId(): ?int
    {
        return collect($this->suppliers)->firstWhere('name', $this->supplierName)['id'] ?? null;
    }

    public function updatedSearch(): void
    {
        if (mb_strlen(trim($this->search)) < 2) {
            $this->results = [];

            return;
        }

        $api = app(LumexioApi::class);
        $products = $this->callApi(fn () => $api->get('/products', ['search' => $this->search, 'per_page' => 8]))['products'] ?? [];
        $variants = $this->callApi(fn () => $api->get('/products/variants', ['search' => $this->search, 'per_page' => 8]))['variants'] ?? [];
        $inCart = collect($this->items)->map(fn (array $item) => $this->lineKey($item));

        $this->results = collect($products)->map(fn (array $product) => [
            'product_id' => $product['id'], 'product_variant_id' => null, 'name' => $product['name'], 'reference' => $product['reference'] ?? '',
            'stock' => (int) $product['quantity'], 'recommended' => (int) ($product['recommended_reorder_quantity'] ?? 0), 'unit_cost' => (float) ($product['wholesale_price'] ?? 0),
        ])->concat(collect($variants)->map(fn (array $variant) => [
            'product_id' => null, 'product_variant_id' => $variant['id'], 'name' => $variant['name'], 'reference' => $variant['reference'] ?? '',
            'stock' => (int) $variant['quantity'], 'recommended' => (int) ($variant['recommended_reorder_quantity'] ?? 0), 'unit_cost' => (float) ($variant['wholesale_price'] ?? 0),
        ]))
            ->reject(fn (array $result) => $inCart->contains($this->lineKey($result)))
            ->take(6)
            ->values()
            ->all();
    }

    private function lineKey(array $line): string
    {
        return $line['product_variant_id'] ? 'v'.$line['product_variant_id'] : 'p'.$line['product_id'];
    }

    public function addResult(int $index): void
    {
        $result = $this->results[$index] ?? null;

        if ($result) {
            $this->items[] = $result + ['supplier_reference' => null, 'quantity' => max(1, $result['recommended'] ?: 50)];
            unset($this->results[$index]);
            $this->results = array_values($this->results);
        }
    }

    public function adjustQuantity(int $index, int $delta): void
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['quantity'] = max(1, $this->items[$index]['quantity'] + $delta);
        }
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    /** @return array{count: int, quantity: int, total: string} */
    public function totals(): array
    {
        return [
            'count' => count($this->items),
            'quantity' => (int) array_sum(array_column($this->items, 'quantity')),
            'total' => Money::format(collect($this->items)->sum(fn (array $item) => $item['quantity'] * $item['unit_cost'])),
        ];
    }

    public function lineTotal(array $item): string
    {
        return Money::format($item['quantity'] * $item['unit_cost']);
    }

    public function openSupplierSheet(): void
    {
        $this->supplierSheetOpen = true;
    }

    public function closeSupplierSheet(): void
    {
        $this->supplierSheetOpen = false;
    }

    public function createSupplier(): void
    {
        $this->resetApiError();

        $created = $this->callApi(fn () => app(LumexioApi::class)->post('/suppliers', array_filter([
            'name' => $this->newSupplierName,
            'email' => $this->newSupplierEmail ?: null,
            'phone' => $this->newSupplierPhone ?: null,
        ])));

        if ($created !== null) {
            $this->loadSuppliers();
            $this->supplierName = $created['supplier']['name'] ?? $this->newSupplierName;
            $this->newSupplierName = $this->newSupplierEmail = $this->newSupplierPhone = '';
            $this->supplierSheetOpen = false;
        }
    }

    public function save(): void
    {
        if ($this->items === []) {
            Dialog::toast('Ajoutez au moins un produit.');

            return;
        }

        $this->resetApiError();
        $this->saving = true;

        $payload = array_filter([
            'name' => $this->name ?: null,
            'supplier_id' => $this->supplierId(),
            'expected_delivery_date' => $this->expectedDeliveryDate ?: null,
            'notes' => $this->notes ?: null,
            'items' => array_map(fn (array $item) => array_filter([
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'],
                'supplier_reference' => $item['supplier_reference'] ?? null,
                'quantity' => (int) $item['quantity'],
                'unit_cost' => (float) $item['unit_cost'],
            ], fn ($value) => $value !== null), $this->items),
        ], fn ($value) => $value !== null);

        $saved = $this->callApi(fn () => $this->orderId === null
            ? app(LumexioApi::class)->post('/supplier-orders', $payload)
            : app(LumexioApi::class)->patch('/supplier-orders/'.$this->orderId, $payload));

        $this->saving = false;

        if ($saved !== null) {
            Dialog::toast('Brouillon enregistré');

            $this->orderId === null
                ? $this->replace('/supplier-orders/'.$saved['order']['id'])
                : $this->back();
        }
    }

    public function render(): View
    {
        return view('native.supplier-order-form');
    }
}
