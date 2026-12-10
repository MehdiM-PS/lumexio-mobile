<?php

namespace App\NativeComponents;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * Stock-tracked products and variants at or under their low-stock threshold, lowest stock
 * first, with the shop's stock counts and valuation. Untracked products are left out by the
 * API.
 */
class StockAlertsTab extends NativeComponent
{
    use HandlesApiErrors;

    private const PER_PAGE = 50;

    /** @var array{total: int, low_stock: int, out_of_stock: int} */
    public array $stats = ['total' => 0, 'low_stock' => 0, 'out_of_stock' => 0];

    /** @var array{total_value: float|int, total_quantity: int}|null */
    public ?array $valuation = null;

    /** all | low | out */
    public string $filter = 'all';

    /** @var list<array{id: int, type: string, name: string, reference: ?string, quantity: int, low_stock_threshold: int}> */
    public array $items = [];

    public int $currentPage = 1;

    public int $lastPage = 1;

    public function mount(): void
    {
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->resetApiError();

        $overview = $this->callApi(fn () => app(LumexioApi::class)->get('/alerts/stock-overview'));
        $this->stats = $overview['stats'] ?? $this->stats;
        $this->valuation = $overview['valuation'] ?? $this->valuation;

        $this->items = [];
        $this->loadPage(1);
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'low', 'out'], true) ? $filter : 'all';
        $this->resetApiError();
        $this->items = [];
        $this->loadPage(1);
    }

    public function loadMore(): void
    {
        if ($this->currentPage < $this->lastPage) {
            $this->loadPage($this->currentPage + 1);
        }
    }

    public function select(string $type, int $id): void
    {
        $item = collect($this->items)->first(fn (array $i): bool => $i['type'] === $type && $i['id'] === $id);

        $this->emit('select-item', $type, $id, $item);
    }

    private function loadPage(int $page): void
    {
        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/alerts/low-stock-items', [
            'filter' => $this->filter,
            'page' => $page,
            'per_page' => self::PER_PAGE,
        ]));

        if ($data === null) {
            return;
        }

        $this->items = [...$this->items, ...($data['items'] ?? [])];
        $this->currentPage = (int) ($data['pagination']['current_page'] ?? $page);
        $this->lastPage = (int) ($data['pagination']['last_page'] ?? $page);
    }

    public function render(): View
    {
        return view('native.stock-alerts-tab');
    }
}
