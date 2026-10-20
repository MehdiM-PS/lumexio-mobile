<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * Stock › Fournisseurs: the supplier directory (GET /suppliers), each row
 * opening the existing supplier form.
 */
class Suppliers extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;

    public string $search = '';

    public array $suppliers = [];

    public function mount(): void
    {
        $this->loadCurrentUser();
        $this->load();
    }

    public function onResume(): void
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

        $this->suppliers = $this->callApi(fn () => app(LumexioApi::class)->get('/suppliers', array_filter([
            'search' => $this->search ?: null,
            'sort_by' => 'name',
            'per_page' => 100,
        ])))['suppliers']['data'] ?? [];
    }

    public function updatedSearch(): void
    {
        $this->load();
    }

    public function select(int $id): void
    {
        $supplier = collect($this->suppliers)->firstWhere('id', $id) ?? ['id' => $id];

        $this->navigate('/suppliers/'.$id, ['supplier' => $supplier]);
    }

    public function goToCreate(): void
    {
        $this->navigate('/suppliers/create');
    }

    public function initials(string $name): string
    {
        return mb_strtoupper(collect(preg_split('/[\s&]+/u', $name))->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode(''));
    }

    public function render(): View
    {
        return view('native.suppliers');
    }
}
