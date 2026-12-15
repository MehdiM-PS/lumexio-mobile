<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Stock › Stock: every active product and variant with its AI stock
 * prediction (days left, recommended quantity, order-by date), grouped by
 * status cards. Products/variants come from GET /products(+/variants),
 * the totals from /alerts/stock-overview and /stock-depletion, back-in-stock
 * waiters from /stock-subscriptions.
 */
#[Lazy]
class Stock extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    /** Status cards: key → label, dot and value tones. */
    public const STATUSES = [
        'all' => ['label' => 'Produits actifs', 'dot' => 'primary', 'fg' => 'on-surface'],
        'out' => ['label' => 'En rupture', 'dot' => 'destructive', 'fg' => 'danger-fg'],
        'd7' => ['label' => 'Rupture < 7 j', 'dot' => 'destructive', 'fg' => 'danger-fg'],
        'd30' => ['label' => 'Rupture < 30 j', 'dot' => 'warning', 'fg' => 'warning-fg'],
        'ok' => ['label' => 'Stock OK', 'dot' => 'success', 'fg' => 'success-fg'],
    ];

    /** Row badge per status. */
    public const BADGES = [
        'out' => ['label' => 'Rupture', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
        'd7' => ['label' => 'Urgent', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
        'd30' => ['label' => 'Attention', 'soft' => 'warning-soft', 'fg' => 'warning-fg', 'dot' => 'warning'],
        'ok' => ['label' => 'OK', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success'],
        'untracked' => ['label' => 'Non suivi', 'soft' => 'surface-variant', 'fg' => 'ink-muted', 'dot' => 'line-strong'],
    ];

    public string $statusFilter = 'all';

    public string $search = '';

    public array $items = [];

    public array $overview = [];

    public int $criticalCount = 0;

    /** product id / "v{variant id}" → back-in-stock subscribers. */
    public array $waiters = [];

    public array $categories = [];

    public array $suppliers = [];

    public array $categoryIds = [];

    public array $supplierIds = [];

    public bool $includeInactive = false;

    public bool $filtersOpen = false;

    /** A background fetch of the list is running (filters, search, revalidation). */
    public bool $loading = false;

    /** The filter sheet's categories and suppliers are being fetched. */
    public bool $loadingFilters = false;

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
            'overview' => ['/alerts/stock-overview'],
            'depletion' => ['/stock-depletion'],
            'subscriptions' => ['/stock-subscriptions'],
            ...$this->itemRequests(),
        ], function (array $r): void {
            $this->currentUser = $r['me']['user'] ?? $this->currentUser;
            $this->overview = $r['overview']['stats'] ?? [];
            $this->criticalCount = (int) ($r['depletion']['stats']['critical'] ?? 0);
            $this->waiters = collect($r['subscriptions']['subscriptions'] ?? [])
                ->mapWithKeys(fn (array $subscription) => [
                    ($subscription['product_variant_id'] ? 'v'.$subscription['product_variant_id'] : (string) $subscription['product_id']) => (int) $subscription['subscriber_count'],
                ])
                ->all();
            $this->setItems($r['products']['products'] ?? [], $r['variants']['variants'] ?? []);
        });
    }

    private function loadItems(): void
    {
        $this->fetchApi($this->itemRequests(), function (array $r): void {
            $this->setItems($r['products']['products'] ?? [], $r['variants']['variants'] ?? []);
        });
    }

    /** @return array{products: array{0: string, 1: array<string, mixed>}, variants: array{0: string, 1: array<string, mixed>}} */
    private function itemRequests(): array
    {
        $query = array_filter([
            'search' => $this->search ?: null,
            'filter' => $this->statusFilter === 'out' ? 'out' : null,
            'category_ids' => $this->categoryIds ?: null,
            'supplier_ids' => $this->supplierIds ?: null,
            'include_inactive' => $this->includeInactive ? 'true' : null,
            'per_page' => 100,
        ]);

        return [
            'products' => ['/products', $query + ['sort' => 'days_left', 'dir' => $this->statusFilter === 'ok' ? 'desc' : 'asc']],
            'variants' => ['/products/variants', array_diff_key($query, ['include_inactive' => true])],
        ];
    }

    private function setItems(array $products, array $variants): void
    {
        $withVariants = collect($variants)->pluck('product_id')->unique();

        $this->items = collect($products)
            ->reject(fn (array $product) => $withVariants->contains($product['id']))
            ->map(fn (array $product) => $product + ['type' => 'product'])
            ->concat(collect($variants)->map(fn (array $variant) => $variant + ['type' => 'variant']))
            ->sortBy(fn (array $item) => $item['quantity'] <= 0 ? -1 : ($item['days_until_stockout'] ?? PHP_INT_MAX))
            ->values()
            ->all();
    }

    public function updatedSearch(): void
    {
        $this->resetApiError();
        $this->loadItems();
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetApiError();
        $this->loadItems();
    }

    public function statusOf(array $item): string
    {
        $days = $item['days_until_stockout'] ?? null;

        return match (true) {
            ($item['tracks_stock'] ?? true) === false => 'untracked',
            (int) $item['quantity'] <= 0 => 'out',
            $days !== null && $days <= 7 => 'd7',
            $days !== null && $days <= 30 => 'd30',
            default => 'ok',
        };
    }

    /** @return array<string, int> */
    public function statusCounts(): array
    {
        $total = (int) ($this->overview['total'] ?? count($this->items));
        $out = (int) ($this->overview['out_of_stock'] ?? 0);
        $d30 = collect($this->items)->filter(fn (array $item) => $this->statusOf($item) === 'd30')->count();

        return [
            'all' => $total,
            'out' => $out,
            'd7' => $this->criticalCount,
            'd30' => $d30,
            'ok' => max(0, $total - $out - $this->criticalCount - $d30),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function rows(): array
    {
        return collect($this->items)
            ->filter(fn (array $item) => $this->statusFilter === 'all' || $this->statusOf($item) === $this->statusFilter)
            ->take(60)
            ->values()
            ->map(function (array $item, int $index) {
                $status = $this->statusOf($item);
                $days = $item['days_until_stockout'] ?? null;
                $orderBy = filled($item['recommended_reorder_date'] ?? null) ? Carbon::parse($item['recommended_reorder_date']) : null;
                $waiters = $this->waiters[$item['type'] === 'variant' ? 'v'.$item['id'] : (string) $item['id']] ?? 0;

                return [
                    'type' => $item['type'],
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'reference' => $item['reference'] ?? '',
                    'initials' => $this->initials($item['name']),
                    'thumb' => ['primary-soft', 'warning-soft', 'info-soft', 'success-soft'][$index % 4],
                    'badge' => self::BADGES[$status],
                    'quantity' => number_format((int) $item['quantity'], 0, ',', ' '),
                    'expected' => ($item['expected_quantity'] ?? 0) > 0 ? '+'.$item['expected_quantity'].' attendu' : '',
                    'days' => match (true) {
                        $status === 'untracked' => '—',
                        $status === 'out' => 'Rupture',
                        default => $days === null ? '—' : $days.' j',
                    },
                    'cover' => match (true) {
                        $status === 'untracked', $status === 'out' => 0,
                        default => $days === null ? 100 : (int) min(100, round($days / 30 * 100)),
                    },
                    'reorder' => ($item['recommended_reorder_quantity'] ?? 0) > 0 ? number_format((int) $item['recommended_reorder_quantity'], 0, ',', ' ') : '—',
                    'demand' => $item['demand_30d'] ?? '—',
                    'when' => match (true) {
                        $status === 'untracked' => 'Stock non suivi par la boutique',
                        $status === 'ok' => 'Aucune commande nécessaire',
                        $status === 'out' || $orderBy === null || $orderBy->lte(today()) => 'Commander maintenant',
                        default => 'Commander avant le '.$orderBy->format('d/m'),
                    },
                    'whenTone' => match ($status) {
                        'out', 'd7' => 'danger-fg',
                        'd30' => 'warning-fg',
                        default => 'on-surface-variant',
                    },
                    'waiters' => $waiters,
                    'item' => $item,
                ];
            })
            ->all();
    }

    public function countLabel(): string
    {
        $count = $this->statusCounts()[$this->statusFilter];

        return $this->statusFilter === 'all'
            ? number_format($count, 0, ',', ' ').' produits · tri par jours restants'
            : number_format($count, 0, ',', ' ').' produits · '.mb_strtolower(self::STATUSES[$this->statusFilter]['label']);
    }

    private function initials(string $name): string
    {
        $words = array_values(array_filter(preg_split('/[\s\-—]+/u', $name) ?: [], fn ($word) => mb_strlen($word) > 1));

        return mb_strtoupper(mb_substr($words[0] ?? $name, 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    public function openItem(string $type, int $id): void
    {
        $row = collect($this->items)->first(fn (array $item) => $item['type'] === $type && $item['id'] === $id);

        $this->navigate('/stock/item/'.$type.'/'.$id, ['item' => $row ?? ['type' => $type, 'id' => $id]]);
    }

    public function newSupplierOrder(): void
    {
        $this->navigate('/supplier-orders/create');
    }

    public function openFilters(): void
    {
        $this->filtersOpen = true;

        if ($this->categories === []) {
            $this->fetchApi([
                'categories' => ['/products/categories'],
                'suppliers' => ['/suppliers', ['per_page' => 100]],
            ], function (array $r): void {
                $this->categories = $r['categories']['categories'] ?? [];
                $this->suppliers = $r['suppliers']['suppliers']['data'] ?? [];
            }, 'loadingFilters');
        }
    }

    public function closeFilters(): void
    {
        $this->filtersOpen = false;
        $this->resetApiError();
        $this->loadItems();
    }

    public function toggleCategory(int $id): void
    {
        $this->categoryIds = in_array($id, $this->categoryIds, true)
            ? array_values(array_diff($this->categoryIds, [$id]))
            : [...$this->categoryIds, $id];
    }

    public function toggleSupplier(int $id): void
    {
        $this->supplierIds = in_array($id, $this->supplierIds, true)
            ? array_values(array_diff($this->supplierIds, [$id]))
            : [...$this->supplierIds, $id];
    }

    public function toggleInactive(): void
    {
        $this->includeInactive = ! $this->includeInactive;
    }

    public function resetFilters(): void
    {
        $this->categoryIds = [];
        $this->supplierIds = [];
        $this->includeInactive = false;
    }

    public function activeFilterCount(): int
    {
        return count($this->categoryIds) + count($this->supplierIds) + ($this->includeInactive ? 1 : 0);
    }

    public function render(): View
    {
        return view('native.stock');
    }
}
