<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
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
 * Ventes › Commandes: period KPIs, the order list (status chips, search,
 * carrier/payment filters, detail sheet) and the payment / carrier
 * analyses. GET /orders/stats gives the period totals; the breakdowns are
 * aggregated here from the period's orders, which the API doesn't
 * summarise.
 */
#[Lazy]
class Orders extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public const PERIODS = ['week' => '7 j', 'days30' => '30 j', 'month' => 'Ce mois', 'year' => 'Année'];

    /** Status chips: order-status type → chip label, row label and theme tones. */
    public const STATUS_TYPES = [
        'in_progress' => ['chip' => 'Payées', 'label' => 'Payée', 'soft' => 'primary-soft', 'fg' => 'primary-fg', 'dot' => 'primary'],
        'shipped' => ['chip' => 'Expédiées', 'label' => 'Expédiée', 'soft' => 'info-soft', 'fg' => 'info-fg', 'dot' => 'info'],
        'delivered' => ['chip' => 'Livrées', 'label' => 'Livrée', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success'],
        'cancelled_refunded' => ['chip' => 'Annulées', 'label' => 'Annulée', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
        'pending_payment' => ['chip' => null, 'label' => 'En attente', 'soft' => 'warning-soft', 'fg' => 'warning-fg', 'dot' => 'warning'],
    ];

    public const BREAKDOWN_COLORS = ['#6F8A14', '#1C86B8', '#E8553A', '#7B5FD0', '#9C9786'];

    /** Orders aggregated per period: 5 pages of 100. */
    private const MAX_PAGES = 5;

    public string $period = 'days30';

    public string $statusFilter = 'all';

    public ?string $carrierFilter = null;

    public ?string $paymentFilter = null;

    public string $search = '';

    /** GET /orders/stats → stats. */
    public array $stats = [];

    /** The period's orders (compact rows), newest first. */
    public array $orders = [];

    /** Server-side search results while `$search` is set. */
    public array $searchResults = [];

    /** Shop's order-status names (lower-cased) → type. */
    public array $statusTypes = [];

    public int $visibleCount = 6;

    /** 0 = share of orders, 1 = shipping fees. */
    public int $carrierMode = 0;

    public bool $filtersOpen = false;

    public ?array $selectedOrder = null;

    /** A background fetch of the period or the search is running. */
    public bool $loading = false;

    /** The tapped order's detail is being fetched. */
    public bool $openingOrder = false;

    public ?int $openingOrderId = null;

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
        [$start, $end] = $this->periodRange();
        $shopId = LocalState::current()->shop_id;
        $page = fn (int $page) => ['/orders', ['start_date' => $start, 'end_date' => $end, 'per_page' => 100, 'page' => $page]];

        $this->fetchApi([
            'me' => ['/auth/me'],
            'stats' => ['/orders/stats', ['start_date' => $start, 'end_date' => $end]],
            'page1' => $page(1),
        ] + (filled($shopId) ? ['statuses' => ["/shops/{$shopId}/order-statuses"]] : []), function (array $r) use ($page): void {
            $this->currentUser = $r['me']['user'] ?? $this->currentUser;
            $this->stats = $r['stats']['stats'] ?? [];
            $this->statusTypes = collect($r['statuses']['statuses'] ?? [])
                ->mapWithKeys(fn (array $status) => [mb_strtolower((string) $status['name']) => $status['type']])
                ->all();
            $this->setOrders([$r['page1']]);

            // The rest of the period's pages, once page 1 says how many there are — fetched together.
            $lastPage = min(self::MAX_PAGES, (int) ($r['page1']['pagination']['last_page'] ?? 1));

            if ($lastPage > 1) {
                $this->fetchApi(
                    collect(range(2, $lastPage))->mapWithKeys(fn (int $n) => ["page{$n}" => $page($n)])->all(),
                    fn (array $more) => $this->setOrders([$r['page1'], ...array_values($more)]),
                );
            }
        });
    }

    /** @param  list<array<string, mixed>|null>  $pages */
    private function setOrders(array $pages): void
    {
        $this->orders = collect($pages)
            ->flatMap(fn (?array $response) => $response['orders'] ?? [])
            ->map(fn (array $order) => $this->compact($order))
            ->all();
        $this->visibleCount = 6;
    }

    /** @return array{0: string, 1: string} */
    private function periodRange(): array
    {
        $end = today();
        $start = match ($this->period) {
            'week' => $end->copy()->subDays(6),
            'month' => $end->copy()->startOfMonth(),
            'year' => $end->copy()->startOfYear(),
            default => $end->copy()->subDays(29),
        };

        return [$start->toDateString(), $end->toDateString()];
    }

    private function compact(array $order): array
    {
        $customer = $order['customer'] ?? null;
        $name = $customer ? trim(($customer['firstname'] ?? '').' '.($customer['lastname'] ?? '')) : '';

        return [
            'id' => $order['id'],
            'reference' => (string) ($order['reference'] ?? ''),
            'client' => $name !== '' ? $name : 'Client invité',
            'date' => $order['order_date'] ?? null,
            'total' => (float) ($order['total_paid_tax_excl'] ?? $order['total_paid'] ?? 0),
            'shipping' => (float) ($order['total_shipping'] ?? 0),
            'payment' => trim((string) ($order['payment_method'] ?? '')) ?: 'Autre',
            'carrier' => trim((string) ($order['carrier_name'] ?? '')) ?: 'Autre',
            'status_label' => (string) ($order['status_label'] ?? $order['status'] ?? ''),
        ];
    }

    public function statusType(array $order): string
    {
        $label = mb_strtolower($order['status_label']);

        return $this->statusTypes[$label] ?? match (true) {
            str_contains($label, 'annul'), str_contains($label, 'rembours'), str_contains($label, 'cancel'), str_contains($label, 'refund') => 'cancelled_refunded',
            str_contains($label, 'livr'), str_contains($label, 'deliver') => 'delivered',
            str_contains($label, 'expédi'), str_contains($label, 'shipped'), str_contains($label, 'fulfilled') => 'shipped',
            str_contains($label, 'attente'), str_contains($label, 'pending') => 'pending_payment',
            default => 'in_progress',
        };
    }

    public function setPeriod(int $index): void
    {
        $this->period = array_keys(self::PERIODS)[$index] ?? 'days30';
        $this->load();
    }

    public function periodIndex(): int
    {
        return (int) array_search($this->period, array_keys(self::PERIODS), true);
    }

    public function setStatusFilter(string $type): void
    {
        $this->statusFilter = $type;
        $this->visibleCount = 6;
    }

    public function updatedSearch(): void
    {
        $this->resetApiError();

        if (blank($this->search)) {
            $this->searchResults = [];

            return;
        }

        $this->fetchApi(['orders' => ['/orders', ['search' => $this->search, 'per_page' => 20]]], function (array $r): void {
            $this->searchResults = array_map(fn (array $order) => $this->compact($order), $r['orders']['orders'] ?? []);
        });
    }

    public function showMore(): void
    {
        $this->visibleCount += 20;
    }

    public function openFilters(): void
    {
        $this->filtersOpen = true;
    }

    public function closeFilters(): void
    {
        $this->filtersOpen = false;
    }

    public function filterCarrier(string $carrier): void
    {
        $this->carrierFilter = $this->carrierFilter === $carrier ? null : $carrier;
    }

    public function filterPayment(string $payment): void
    {
        $this->paymentFilter = $this->paymentFilter === $payment ? null : $payment;
    }

    public function resetFilters(): void
    {
        $this->carrierFilter = null;
        $this->paymentFilter = null;
    }

    public function setCarrierMode(int $mode): void
    {
        $this->carrierMode = $mode;
    }

    /** @return list<array<string, mixed>> */
    public function filteredOrders(): array
    {
        $source = filled($this->search) ? $this->searchResults : $this->orders;

        return array_values(array_filter($source, fn (array $order) => ($this->statusFilter === 'all' || $this->statusType($order) === $this->statusFilter)
            && ($this->carrierFilter === null || $order['carrier'] === $this->carrierFilter)
            && ($this->paymentFilter === null || $order['payment'] === $this->paymentFilter)));
    }

    /** @return list<array<string, mixed>> */
    public function visibleOrders(): array
    {
        return array_map(function (array $order) {
            $type = self::STATUS_TYPES[$this->statusType($order)];
            $date = $order['date'] ? Carbon::parse($order['date'])->setTimezone(config('app.timezone')) : null;

            return $order + [
                'initials' => $this->initials($order['client']),
                'avatar' => ['primary-soft', 'info-soft', 'warning-soft', 'success-soft', 'danger-soft'][$order['id'] % 5],
                'day' => $date?->format('d/m') ?? '',
                'amount' => Money::format($order['total']),
                'status' => $type,
            ];
        }, array_slice($this->filteredOrders(), 0, $this->visibleCount));
    }

    public function hasMoreOrders(): bool
    {
        return count($this->filteredOrders()) > $this->visibleCount;
    }

    /** @return list<array{key: string, label: string, dot: string}> */
    public function statusChips(): array
    {
        return [
            ['key' => 'all', 'label' => 'Toutes', 'dot' => 'line-strong'],
            ...collect(self::STATUS_TYPES)
                ->filter(fn (array $type) => $type['chip'] !== null)
                ->map(fn (array $type, string $key) => ['key' => $key, 'label' => $type['chip'], 'dot' => $type['dot']])
                ->values()
                ->all(),
        ];
    }

    /**
     * KPI tiles: Commandes, Annulation, Panier moyen, Paiement.
     *
     * @return list<array<string, string>>
     */
    public function kpis(): array
    {
        $count = count($this->orders);
        $cancelled = count(array_filter($this->orders, fn (array $order) => $this->statusType($order) === 'cancelled_refunded'));
        $topPayment = $this->paymentBreakdown()[0] ?? null;

        return [
            ['label' => 'Commandes', 'value' => number_format((int) ($this->stats['total_orders'] ?? $count), 0, ',', ' '), 'hint' => 'Selon la période et les filtres', 'soft' => 'primary-soft', 'fg' => 'primary-fg', 'icon' => 'bag'],
            ['label' => 'Annulation', 'value' => $count > 0 ? number_format($cancelled / $count * 100, 1, ',', ' ').' %' : '—', 'hint' => 'Annulées ou remboursées', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'icon' => 'cancel'],
            ['label' => 'Panier moyen', 'value' => Money::format($this->stats['avg_order_value'] ?? 0), 'hint' => 'Hors taxes, commandes valides', 'soft' => 'info-soft', 'fg' => 'info-fg', 'icon' => 'cart'],
            ['label' => 'Paiement', 'value' => $topPayment['name'] ?? '—', 'hint' => $topPayment ? $topPayment['percent'].' % des commandes' : 'Aucune commande', 'soft' => 'surface-variant', 'fg' => 'ink-muted', 'icon' => 'card'],
        ];
    }

    /** @return list<array{name: string, count: int, percent: int, color: string}> */
    public function paymentBreakdown(): array
    {
        return $this->breakdown('payment', fn (array $orders) => count($orders));
    }

    /**
     * Carriers by share of orders (mode 0) or shipping fees (mode 1).
     *
     * @return list<array{name: string, value: string, percent: int}>
     */
    public function carrierRows(): array
    {
        $rows = $this->breakdown('carrier', fn (array $orders) => count($orders), 4);
        $fees = collect($this->orders)->groupBy('carrier')->map(fn ($orders) => $orders->sum('shipping'));
        $maxFee = max(1e-6, (float) $fees->max());
        $maxShare = max(1, $rows[0]['percent'] ?? 1);

        return array_map(fn (array $row) => [
            'name' => $row['name'],
            'value' => $this->carrierMode === 0 ? $row['percent'].' %' : Money::format($fees[$row['name']] ?? 0, 0),
            'percent' => $this->carrierMode === 0
                ? (int) round($row['percent'] / $maxShare * 100)
                : (int) round(($fees[$row['name']] ?? 0) / $maxFee * 100),
        ], $rows);
    }

    /**
     * Group the period's orders by a field, biggest first, the tail folded
     * into "Autres".
     *
     * @return list<array{name: string, count: int, percent: int, color: string}>
     */
    private function breakdown(string $field, callable $measure, int $limit = 4): array
    {
        $total = count($this->orders);

        if ($total === 0) {
            return [];
        }

        $groups = collect($this->orders)->groupBy($field)->map(fn ($orders) => $measure($orders->all()))->sortDesc();
        $top = $groups->take($limit);
        if ($groups->count() > $limit) {
            $top = $groups->take($limit - 1)->put('Autres', $groups->slice($limit - 1)->sum());
        }

        return $top->keys()->values()->map(fn (string $name, int $i) => [
            'name' => $name,
            'count' => (int) $top[$name],
            'percent' => (int) round($top[$name] / $total * 100),
            'color' => self::BREAKDOWN_COLORS[$i] ?? self::BREAKDOWN_COLORS[4],
        ])->all();
    }

    public function openOrder(int $id): void
    {
        $this->openingOrderId = $id;

        $this->fetchApi(['order' => ['/orders/'.$id]], function (array $r): void {
            $this->selectedOrder = $r['order']['order'] ?? null;
            $this->openingOrderId = null;
        }, 'openingOrder');
    }

    public function closeOrder(): void
    {
        $this->selectedOrder = null;
    }

    public function initials(string $name): string
    {
        $parts = array_values(array_filter(explode(' ', $name)));

        return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }

    public function render(): View
    {
        return view('native.orders');
    }
}
