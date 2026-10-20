<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Actions: the AI recommendations — open ones by priority with their
 * actions, plus the done (with resolution follow-up) and rejected lists
 * (GET /recommendations, /recommendations/actioned, /recommendations/rejected).
 */
class Recommendations extends NativeComponent
{
    use HandlesApiErrors;
    use HasHeaderChrome;

    public const VIEWS = ['Ouvertes', 'Effectuées', 'Rejetées'];

    public const PRIORITIES = [
        'all' => ['label' => 'Toutes priorités', 'dot' => 'line-strong'],
        'high' => ['label' => 'Urgent', 'dot' => 'destructive', 'soft' => 'danger-soft', 'fg' => 'danger-fg'],
        'medium' => ['label' => 'Recommandé', 'dot' => 'warning', 'soft' => 'warning-soft', 'fg' => 'warning-fg'],
        'low' => ['label' => 'Suggestion', 'dot' => 'primary', 'soft' => 'primary-soft', 'fg' => 'primary-fg'],
    ];

    public int $viewIndex = 0;

    public string $priorityFilter = 'all';

    public array $open = [];

    public array $actioned = [];

    public array $rejected = [];

    public function mount(): void
    {
        $this->loadCurrentUser();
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
        $api = app(LumexioApi::class);

        $this->open = $this->callApi(fn () => $api->get('/recommendations'))['recommendations'] ?? [];
        $this->actioned = $this->callApi(fn () => $api->get('/recommendations/actioned'))['recommendations'] ?? [];
        $this->rejected = $this->callApi(fn () => $api->get('/recommendations/rejected'))['recommendations'] ?? [];

        $this->syncBadge();
    }

    /** Keeps the Actions tab badge in step with the open list. */
    private function syncBadge(): void
    {
        LocalState::current()->update(['open_recommendation_count' => count($this->open)]);
    }

    public function setView(int $index): void
    {
        $this->viewIndex = $index;
    }

    public function setPriorityFilter(string $priority): void
    {
        $this->priorityFilter = $priority;
    }

    public function showUrgentOnly(): void
    {
        $this->viewIndex = 0;
        $this->priorityFilter = 'high';
    }

    public function urgentCount(): int
    {
        return collect($this->open)->where('priority', 'high')->count();
    }

    /** "Ouvertes 4" style labels. */
    public function viewLabels(): array
    {
        return [
            'Ouvertes '.count($this->open),
            'Effectuées '.count($this->actioned),
            'Rejetées '.count($this->rejected),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function openCards(): array
    {
        return collect($this->open)
            ->filter(fn (array $recommendation) => $this->priorityFilter === 'all' || $recommendation['priority'] === $this->priorityFilter)
            ->map(fn (array $recommendation) => [
                'id' => $recommendation['id'],
                'priority' => self::PRIORITIES[$recommendation['priority']] ?? self::PRIORITIES['low'],
                'type' => $recommendation['type_label'] ?? $recommendation['type'],
                'new' => ($recommendation['freshness_label'] ?? null) === 'Nouveau',
                'title' => $recommendation['title'],
                'reference' => $recommendation['ref'] ?? null,
                'description' => $recommendation['description'] ?? '',
                'fields' => array_slice($recommendation['data_fields'] ?? [], 0, 4),
                'actions' => $recommendation['actions'] ?? [],
            ])
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function closedCards(): array
    {
        if ($this->viewIndex === 1) {
            return array_map(fn (array $recommendation) => [
                'id' => $recommendation['id'],
                'title' => $recommendation['title'],
                'status' => ($recommendation['actioned_status'] ?? null) === 'resolved' ? 'Résolue — le signal a disparu' : 'Effectuée · suivi en cours',
                'tone' => ($recommendation['actioned_status'] ?? null) === 'resolved' ? 'success' : 'primary',
                'undo' => 'Rouvrir',
                'method' => 'reopen',
            ], $this->actioned);
        }

        return array_map(fn (array $recommendation) => [
            'id' => $recommendation['id'],
            'title' => $recommendation['title'],
            'status' => 'Rejetée · ne sera plus proposée',
            'tone' => 'muted',
            'undo' => 'Restaurer',
            'method' => 'unreject',
        ], $this->rejected);
    }

    public function markDone(int $id): void
    {
        $this->act($id, 'done', 'Marquée comme effectuée');
    }

    public function reject(int $id): void
    {
        $this->act($id, 'reject', 'Recommandation écartée');
    }

    public function reopen(int $id): void
    {
        $this->act($id, 'reopen', 'Recommandation rouverte');
    }

    public function unreject(int $id): void
    {
        $this->act($id, 'unreject', 'Recommandation restaurée');
    }

    private function act(int $id, string $action, string $toast): void
    {
        $this->resetApiError();

        if ($this->callApi(fn () => app(LumexioApi::class)->post("/recommendations/{$id}/{$action}")) !== null) {
            Dialog::toast($toast);
            $this->bustApiCache();
            $this->load();
        }
    }

    public function render(): View
    {
        return view('native.recommendations');
    }
}
