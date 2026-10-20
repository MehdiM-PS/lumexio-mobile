<?php

namespace App\NativeComponents;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class StockRestockTab extends NativeComponent
{
    use HandlesApiErrors;

    /** Urgency filters accepted by GET /restock, in display order. */
    public const URGENCIES = [
        'all' => 'Tous',
        'urgent' => 'Urgent',
        'week' => '7 jours',
        'month' => '30 jours',
    ];

    public string $search = '';

    public string $urgency = 'all';

    public array $suggestions = [];

    public function mount(): void
    {
        $this->load();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function refresh(): void
    {
        $this->bustApiCache();
        $this->load();
    }

    private function load(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/restock', [
            'search' => $this->search ?: null,
            'urgency' => $this->urgency,
        ]));

        $this->suggestions = $data['suggestions'] ?? [];
    }

    public function updatedSearch(): void
    {
        $this->refresh();
    }

    public function setUrgency(string $urgency): void
    {
        if (! array_key_exists($urgency, self::URGENCIES)) {
            return;
        }

        $this->urgency = $urgency;
        $this->refresh();
    }

    public function render(): View
    {
        return view('native.stock-restock-tab');
    }
}
