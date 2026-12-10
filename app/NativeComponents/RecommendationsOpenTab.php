<?php

namespace App\NativeComponents;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class RecommendationsOpenTab extends NativeComponent
{
    use HandlesApiErrors;

    public string $priorityFilter = 'all';

    public array $recommendations = [];

    public array $stats = ['total' => 0, 'high_priority' => 0];

    public function mount(): void
    {
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/recommendations', [
            'priority' => $this->priorityFilter === 'all' ? null : $this->priorityFilter,
        ]));

        $this->recommendations = $data['recommendations'] ?? [];
        $this->stats = $data['stats'] ?? $this->stats;
    }

    public function setPriorityFilter(string $priority): void
    {
        $this->priorityFilter = $priority;
        $this->refresh();
    }

    public function groupedRecommendations(): array
    {
        return collect($this->recommendations)->groupBy('group')->all();
    }

    public function isNew(string $createdAt): bool
    {
        return Carbon::parse($createdAt)->greaterThan(now()->subHours(24));
    }

    /**
     * "Nouveau", "Mis à jour il y a …" or "Active depuis …" as the API words it, else the
     * local 24-hour rule for an API that does not send it yet.
     *
     * @param  array<string, mixed>  $recommendation
     */
    public function freshnessLabel(array $recommendation): ?string
    {
        if (filled($recommendation['freshness_label'] ?? null)) {
            return $recommendation['freshness_label'];
        }

        return $this->isNew($recommendation['created_at']) ? 'Nouveau' : null;
    }

    public function canAct(): bool
    {
        return LocalState::current()->canEdit('recommendations');
    }

    public function markDone(int $id): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/recommendations/'.$id.'/done'));

        if ($result !== null) {
            $this->recommendations = array_values(array_filter($this->recommendations, fn ($r) => $r['id'] !== $id));
        }
    }

    public function reject(int $id): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/recommendations/'.$id.'/reject'));

        if ($result !== null) {
            $this->recommendations = array_values(array_filter($this->recommendations, fn ($r) => $r['id'] !== $id));
        }
    }

    public function render(): View
    {
        return view('native.recommendations-open-tab');
    }
}
