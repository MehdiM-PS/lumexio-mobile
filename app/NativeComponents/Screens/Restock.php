<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\Transition;
use Native\Mobile\Facades\Dialog;

/**
 * Stock › Réappro: GET /restock suggestions grouped by supplier, with a
 * selection "cart" that becomes supplier-order drafts — one supplier opens
 * the prefilled form, several are drafted directly (POST /supplier-orders).
 */
#[Lazy]
class Restock extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public string $search = '';

    /** Supplier id as string, '' for "Sans fournisseur assigné", null for all. */
    public ?string $supplierFilter = null;

    public array $suggestions = [];

    /** Selected suggestion keys ("p12" / "v34"). */
    public array $selected = [];

    /** The suggestions are being fetched in the background (search). */
    public bool $loading = false;

    /** The draft orders of several suppliers are being created. */
    public bool $creatingOrders = false;

    public function mount(): void
    {
        $this->loadCurrentUser();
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

        $this->fetchApi(['restock' => ['/restock', array_filter([
            'search' => $this->search ?: null,
            'urgency' => 'month',
        ])]], function (array $r): void {
            $this->suggestions = $r['restock']['suggestions'] ?? [];

            $keys = array_map(fn (array $suggestion) => $this->keyOf($suggestion), $this->suggestions);
            $this->selected = array_values(array_intersect($this->selected, $keys));
        });
    }

    public function updatedSearch(): void
    {
        $this->load();
    }

    public function keyOf(array $suggestion): string
    {
        return $suggestion['product_variant_id'] ? 'v'.$suggestion['product_variant_id'] : 'p'.$suggestion['product_id'];
    }

    private function isUrgent(array $suggestion): bool
    {
        return ($suggestion['commander_maintenant'] ?? false) || ($suggestion['days_until_stockout'] ?? 99) <= 7 || (int) $suggestion['current_stock'] <= 0;
    }

    private function cost(array $suggestion): float
    {
        return (int) $suggestion['recommended_reorder_quantity'] * (float) ($suggestion['unit_cost'] ?? 0);
    }

    public function setSupplierFilter(?string $supplier = null): void
    {
        $this->supplierFilter = $supplier;
    }

    public function toggle(string $key): void
    {
        $this->selected = in_array($key, $this->selected, true)
            ? array_values(array_diff($this->selected, [$key]))
            : [...$this->selected, $key];
    }

    public function toggleGroup(string $supplier): void
    {
        $keys = collect($this->suggestions)
            ->filter(fn (array $suggestion) => (string) ($suggestion['supplier_id'] ?? '') === $supplier)
            ->map(fn (array $suggestion) => $this->keyOf($suggestion))
            ->values()
            ->all();

        $this->selected = array_diff($keys, $this->selected) === []
            ? array_values(array_diff($this->selected, $keys))
            : array_values(array_unique([...$this->selected, ...$keys]));
    }

    /** @return array{products: int, urgent: int, suppliers: int, value: string, summary: string} */
    public function kpis(): array
    {
        $suppliers = collect($this->suggestions)->pluck('supplier_id')->filter()->unique()->count();
        $products = count($this->suggestions);

        return [
            'products' => $products,
            'urgent' => collect($this->suggestions)->filter(fn (array $suggestion) => $this->isUrgent($suggestion))->count(),
            'suppliers' => $suppliers,
            'value' => Money::format(collect($this->suggestions)->sum(fn (array $suggestion) => $this->cost($suggestion)), 0),
            'summary' => "{$products} produit(s) à réapprovisionner auprès de {$suppliers} fournisseur(s).",
        ];
    }

    /** @return list<array{key: string, label: string}> */
    public function supplierChips(): array
    {
        return collect($this->suggestions)
            ->unique(fn (array $suggestion) => (string) ($suggestion['supplier_id'] ?? ''))
            ->map(fn (array $suggestion) => [
                'key' => (string) ($suggestion['supplier_id'] ?? ''),
                'label' => $suggestion['supplier_name'] ?? 'Sans fournisseur',
            ])
            ->sortBy(fn (array $chip) => $chip['key'] === '' ? 'zzz' : $chip['label'])
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function groups(): array
    {
        return collect($this->suggestions)
            ->groupBy(fn (array $suggestion) => (string) ($suggestion['supplier_id'] ?? ''))
            ->filter(fn ($items, string $supplier) => $this->supplierFilter === null || $supplier === $this->supplierFilter)
            ->sortBy(fn ($items, string $supplier) => $supplier === '' ? 'zzz' : $items->first()['supplier_name'])
            ->map(function ($items, string $supplier) {
                $rows = $items->map(function (array $suggestion) {
                    $days = $suggestion['days_until_stockout'] ?? null;
                    $key = $this->keyOf($suggestion);

                    return [
                        'key' => $key,
                        'type' => $suggestion['product_variant_id'] ? 'variant' : 'product',
                        'id' => $suggestion['product_variant_id'] ?: $suggestion['product_id'],
                        'name' => $suggestion['name'],
                        'days' => (int) $suggestion['current_stock'] <= 0 ? 'Rupture' : ($days === null ? '—' : $days.' j'),
                        'urgent' => $this->isUrgent($suggestion),
                        'meta' => 'Stock '.(int) $suggestion['current_stock'].' · vente moy. '.(int) round((float) ($suggestion['avg_monthly_sales'] ?? 0)).'/mois · dem. 30 j '.(int) ($suggestion['demand_30d'] ?? 0),
                        'quantity' => (int) $suggestion['recommended_reorder_quantity'],
                        'cost' => Money::format($this->cost($suggestion), 0),
                        'when' => ($suggestion['commander_maintenant'] ?? false) || (int) $suggestion['current_stock'] <= 0 || $days === null
                            ? 'Commander maintenant'
                            : 'Avant le '.today()->addDays(max(0, $days - 3))->format('d/m'),
                        'selected' => in_array($key, $this->selected, true),
                    ];
                })->values()->all();

                return [
                    'key' => $supplier,
                    'name' => $supplier === '' ? 'Sans fournisseur assigné' : $items->first()['supplier_name'],
                    'meta' => count($rows).' produit(s) · '.Money::format($items->sum(fn (array $suggestion) => $this->cost($suggestion)), 0).' HT',
                    'allSelected' => collect($rows)->every('selected'),
                    'rows' => $rows,
                ];
            })
            ->values()
            ->all();
    }

    /** @return array{count: int, value: string, orders: int} */
    public function cart(): array
    {
        $chosen = collect($this->suggestions)->filter(fn (array $suggestion) => in_array($this->keyOf($suggestion), $this->selected, true));

        return [
            'count' => $chosen->count(),
            'value' => Money::format($chosen->sum(fn (array $suggestion) => $this->cost($suggestion)), 0),
            'orders' => max(1, $chosen->pluck('supplier_id')->unique()->count()),
        ];
    }

    /**
     * One supplier: open the prefilled form. Several: draft one order per
     * supplier straight away and show them in Commandes fournisseurs.
     */
    public function createOrders(): void
    {
        $bySupplier = collect($this->suggestions)
            ->filter(fn (array $suggestion) => in_array($this->keyOf($suggestion), $this->selected, true))
            ->groupBy(fn (array $suggestion) => (string) ($suggestion['supplier_id'] ?? ''));

        if ($bySupplier->isEmpty()) {
            return;
        }

        $lines = fn ($items) => $items->map(fn (array $suggestion) => [
            'product_id' => $suggestion['product_variant_id'] ? null : $suggestion['product_id'],
            'product_variant_id' => $suggestion['product_variant_id'],
            'name' => $suggestion['name'],
            'reference' => $suggestion['reference'] ?? '',
            'supplier_reference' => $suggestion['supplier_reference'] ?? null,
            'stock' => (int) $suggestion['current_stock'],
            'quantity' => max(1, (int) $suggestion['recommended_reorder_quantity']),
            'recommended' => (int) $suggestion['recommended_reorder_quantity'],
            'unit_cost' => (float) ($suggestion['unit_cost'] ?? 0),
        ])->values()->all();

        if ($bySupplier->count() === 1) {
            $this->navigate('/supplier-orders/create', [
                'supplier_id' => $bySupplier->keys()->first() ?: null,
                'items' => $lines($bySupplier->first()),
            ]);

            return;
        }

        $this->resetApiError();
        $this->createNextOrder($bySupplier->map(fn ($items, $supplier) => array_filter([
            'supplier_id' => $supplier !== '' ? (int) $supplier : null,
            'name' => 'Réappro '.Carbon::today()->format('d/m'),
            'items' => array_map(fn (array $line) => array_intersect_key($line, array_flip(['product_id', 'product_variant_id', 'supplier_reference', 'quantity', 'unit_cost'])), $lines($items)),
        ], fn ($value) => $value !== null))->values()->all(), $bySupplier->count());
    }

    /**
     * One supplier's draft at a time on the background lane, stopping at
     * the first failure (already reported on the screen).
     *
     * @param  list<array<string, mixed>>  $orders
     */
    private function createNextOrder(array $orders, int $total): void
    {
        if ($orders === []) {
            Dialog::toast($total.' commandes créées en brouillon');
            $this->selected = [];
            $this->replace('/stock/supplier-orders')->transition(Transition::Fade);

            return;
        }

        $order = array_shift($orders);

        $this->sendApi('post', '/supplier-orders', $order, function (?array $created) use ($orders, $total): void {
            if ($created !== null) {
                $this->createNextOrder($orders, $total);
            }
        }, 'creatingOrders');
    }

    public function openItem(string $type, int $id): void
    {
        $this->navigate('/stock/item/'.$type.'/'.$id);
    }

    public function render(): View
    {
        return view('native.restock');
    }
}
