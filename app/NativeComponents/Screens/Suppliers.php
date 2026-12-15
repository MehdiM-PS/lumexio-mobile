<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Stock › Fournisseurs: the supplier directory (GET /suppliers), each row
 * opening the existing supplier form.
 */
#[Lazy]
class Suppliers extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public string $search = '';

    public array $suppliers = [];

    /** The list is being fetched in the background (search, return from a form). */
    public bool $loading = false;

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

    protected function load(): void
    {
        $this->resetApiError();

        $this->fetchApi(['suppliers' => ['/suppliers', array_filter([
            'search' => $this->search ?: null,
            'sort_by' => 'name',
            'per_page' => 100,
        ])]], function (array $r): void {
            $this->suppliers = $r['suppliers']['suppliers']['data'] ?? [];
        });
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
