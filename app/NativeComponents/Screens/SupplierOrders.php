<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Support\Money;
use App\Support\SupplierOrderPresenter;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Stock › Commandes fournisseurs (GET /supplier-orders): stats, search,
 * status chips, "Masquer les terminées", and the order cards.
 */
#[Lazy]
class SupplierOrders extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public string $search = '';

    public ?string $statusFilter = null;

    public bool $hideCompleted = false;

    public array $orders = [];

    public array $stats = ['total' => 0, 'pending' => 0, 'pending_value' => 0, 'received_month' => 0];

    public int $currentPage = 1;

    public bool $hasMorePages = false;

    /** The list is being fetched in the background (filters, search, return). */
    public bool $loading = false;

    /** The next page is being fetched. */
    public bool $loadingMore = false;

    public function mount(): void
    {
        $this->loadCurrentUser();
        $this->loadFromCache();
    }

    public function onResume(): void
    {
        $this->load();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function refresh(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->load());
    }

    private function listParameters(int $page): array
    {
        return array_filter([
            'search' => $this->search ?: null,
            'status' => $this->statusFilter,
            'hide_completed' => $this->hideCompleted ? 'true' : null,
            'sort_by' => 'created_at',
            'sort_dir' => 'desc',
            'per_page' => 20,
            'page' => $page,
        ]);
    }

    protected function load(): void
    {
        $this->resetApiError();

        $this->fetchApi(['orders' => ['/supplier-orders', $this->listParameters(1)]], function (array $r): void {
            $data = $r['orders'];

            $this->orders = $data['orders']['data'] ?? [];
            $this->stats = $data['stats'] ?? $this->stats;
            $this->currentPage = 1;
            $this->hasMorePages = ($data['orders']['pagination']['last_page'] ?? 1) > 1;
        });
    }

    public function loadMore(): void
    {
        $this->fetchApi(['orders' => ['/supplier-orders', $this->listParameters($this->currentPage + 1)]], function (array $r): void {
            $data = $r['orders'];

            if ($data !== null) {
                $this->orders = [...$this->orders, ...($data['orders']['data'] ?? [])];
                $this->currentPage++;
                $this->hasMorePages = $this->currentPage < ($data['orders']['pagination']['last_page'] ?? $this->currentPage);
            }
        }, 'loadingMore');
    }

    public function updatedSearch(): void
    {
        $this->load();
    }

    public function setStatusFilter(?string $status = null): void
    {
        $this->statusFilter = $status;
        $this->load();
    }

    public function toggleHideCompleted(): void
    {
        $this->hideCompleted = ! $this->hideCompleted;
        $this->load();
    }

    /** @return list<array<string, mixed>> */
    public function cards(): array
    {
        return array_map(function (array $order) {
            $tone = SupplierOrderPresenter::status($order['status']);
            [$dateLabel, $date] = match (true) {
                $order['status'] === 'recue' && filled($order['delivered_at'] ?? null) => ['livrée le', $order['delivered_at']],
                in_array($order['status'], SupplierOrderPresenter::PENDING, true) && filled($order['expected_delivery_date'] ?? null) => ['livraison prévue', $order['expected_delivery_date']],
                default => ['créée le', $order['created_at']],
            };

            return [
                'id' => $order['id'],
                'name' => $order['name'] ?: $order['reference'],
                'reference' => $order['reference'],
                'supplier' => $order['supplier']['name'] ?? 'Sans fournisseur',
                'status' => $tone,
                'segments' => SupplierOrderPresenter::segments($order['status']),
                'cancelled' => $order['status'] === 'annulee',
                'meta' => (isset($order['items_count']) ? $order['items_count'].' articles · ' : '').$dateLabel.' '.Carbon::parse($date)->format('d/m'),
                'total' => Money::format($order['total_ht'] ?? 0, 0),
            ];
        }, $this->orders);
    }

    public function openOrder(string $id): void
    {
        $this->navigate('/supplier-orders/'.$id);
    }

    public function newOrder(): void
    {
        $this->navigate('/supplier-orders/create');
    }

    public function render(): View
    {
        return view('native.supplier-orders');
    }
}
