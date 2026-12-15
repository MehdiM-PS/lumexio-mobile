<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Actions: the AI recommendations — open ones by priority with their
 * actions, plus the done (with resolution follow-up) and rejected lists
 * (GET /recommendations, /recommendations/actioned, /recommendations/rejected).
 */
#[Lazy]
class Recommendations extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public const VIEWS = ['Ouvertes', 'Effectuées', 'Rejetées'];

    /** French chip labels for types whose API `type_label` is still a raw slug. */
    private const TYPE_LABELS = ['stock_revenue_risk' => 'Réassort', 'restock' => 'Réassort'];

    public const PRIORITIES = [
        'all' => ['label' => 'Toutes priorités', 'dot' => 'line-strong'],
        'high' => ['label' => 'Urgent', 'dot' => 'destructive', 'soft' => 'danger-soft', 'fg' => 'danger-fg'],
        'medium' => ['label' => 'Recommandé', 'dot' => 'warning', 'soft' => 'warning-soft', 'fg' => 'warning-fg'],
        'low' => ['label' => 'Suggestion', 'dot' => 'primary', 'soft' => 'primary-soft', 'fg' => 'primary-fg'],
    ];

    /**
     * The web's follow-up badge for a done recommendation (AiRecommendation `actioned_status`);
     * any other status means the signal is still detected.
     *
     * @var array<string, array{label: string, tone: string}>
     */
    public const ACTIONED_STATUSES = [
        'resolved' => ['label' => 'Résolue — le signal a disparu', 'tone' => 'success'],
        'observing' => ['label' => 'En observation — effet mesuré à 30 jours', 'tone' => 'info'],
        'effective' => ['label' => 'A fait vendre', 'tone' => 'success'],
        'no_effect' => ['label' => 'Sans effet sur les ventes', 'tone' => 'muted'],
        'price_unchanged' => ['label' => 'Prix inchangé', 'tone' => 'muted'],
        'monitoring' => ['label' => 'Encore détectée — à ajuster', 'tone' => 'warning'],
    ];

    public int $viewIndex = 0;

    public string $priorityFilter = 'all';

    public array $open = [];

    public array $actioned = [];

    public array $rejected = [];

    /** The lists are being fetched in the background (after an action). */
    public bool $loading = false;

    /** A recommendation is being marked, rejected or restored. */
    public bool $acting = false;

    public ?int $actingId = null;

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

        $this->fetchApi([
            'open' => ['/recommendations'],
            'actioned' => ['/recommendations/actioned'],
            'rejected' => ['/recommendations/rejected'],
        ], function (array $r): void {
            $this->open = $r['open']['recommendations'] ?? [];
            $this->actioned = $r['actioned']['recommendations'] ?? [];
            $this->rejected = $r['rejected']['recommendations'] ?? [];

            $this->syncBadge();
        });
    }

    /** Keeps the Actions tab badge in step with the open list. */
    private function syncBadge(): void
    {
        LocalState::current()->update(['open_recommendation_count' => count($this->open)]);
    }

    /** Marking, rejecting and restoring need edit access to the Actions page of the current shop. */
    public function canEdit(): bool
    {
        return LocalState::current()->canEdit('recommendations');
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

    /**
     * The API's `type_label` is sometimes the slug itself ("Stock_revenue_risk");
     * fall back to a known French label, then to the group label.
     */
    private function typeLabel(array $recommendation): string
    {
        $type = (string) ($recommendation['type'] ?? '');
        $label = (string) ($recommendation['type_label'] ?? '');

        if ($label !== '' && ! str_contains($label, '_') && strcasecmp(str_replace(' ', '_', $label), $type) !== 0) {
            return $label;
        }

        return self::TYPE_LABELS[$type] ?? $recommendation['group_label'] ?? $label;
    }

    /** @return list<array<string, mixed>> */
    public function openCards(): array
    {
        return collect($this->open)
            ->filter(fn (array $recommendation) => $this->priorityFilter === 'all' || $recommendation['priority'] === $this->priorityFilter)
            ->map(fn (array $recommendation) => [
                'id' => $recommendation['id'],
                'priority' => self::PRIORITIES[$recommendation['priority']] ?? self::PRIORITIES['low'],
                'type' => $this->typeLabel($recommendation),
                'new' => ($recommendation['freshness_label'] ?? null) === 'Nouveau',
                'freshness' => $recommendation['freshness_label'] ?? null,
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
            return array_map(function (array $recommendation): array {
                $status = self::ACTIONED_STATUSES[$recommendation['actioned_status'] ?? 'monitoring'] ?? self::ACTIONED_STATUSES['monitoring'];

                return [
                    'id' => $recommendation['id'],
                    'title' => $recommendation['title'],
                    'status' => $status['label'],
                    'tone' => $status['tone'],
                    'undo' => 'Rouvrir',
                    'method' => 'reopen',
                ];
            }, $this->actioned);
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
        $this->actingId = $id;

        $this->sendApi('post', "/recommendations/{$id}/{$action}", [], function (?array $result) use ($toast): void {
            $this->actingId = null;

            if ($result !== null) {
                Dialog::toast($toast);
                $this->bustApiCache();
                $this->load();
            }
        }, 'acting');
    }

    public function render(): View
    {
        return view('native.recommendations');
    }
}
