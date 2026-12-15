<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\LoadsFromCache;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;

/**
 * Open alerts of the shop, grouped by type under their level (incident, then to handle, then
 * signal), as on the web alerts page. An item can be snoozed for 7 days or dismissed for the
 * team when the member may (`dismissible`), and opens the native screen where it is handled.
 */
#[Lazy]
class Alerts extends NativeComponent
{
    use HandlesApiErrors;
    use LoadsFromCache;

    /**
     * Levels in display order, with their French label and theme tones.
     *
     * @var array<string, array{label: string, dot: string, soft: string, fg: string}>
     */
    public const LEVELS = [
        'incident' => ['label' => 'Incident', 'dot' => 'destructive', 'soft' => 'danger-soft', 'fg' => 'danger-fg'],
        'action' => ['label' => 'À traiter', 'dot' => 'accent', 'soft' => 'info-soft', 'fg' => 'info-fg'],
        'signal' => ['label' => 'Signal', 'dot' => 'chart', 'soft' => 'surface-variant', 'fg' => 'ink-muted'],
    ];

    /**
     * Web page an alert points to (its `action_url` path) → the native screen handling it.
     * Pages the app doesn't have (SEO, returns, catalogue, shop settings) open nothing.
     *
     * @var array<string, string>
     */
    private const SCREENS = [
        '#^/ca-ventes$#' => '/sales',
        '#^/orders$#' => '/sales/orders',
        '#^/analytics/abandoned-carts$#' => '/sales/carts',
        '#^/analytics/churn$#' => '/sales/customers',
        '#^/stock$#' => '/stock',
        '#^/restock$#' => '/stock/restock',
        '#^/supplier-orders/([0-9a-f-]+)$#' => '/supplier-orders/$1',
    ];

    private const SNOOZE_DAYS = 7;

    public ?string $levelFilter = null;

    /** @var array<string, list<array<string, mixed>>> */
    public array $levels = ['incident' => [], 'action' => [], 'signal' => []];

    /** @var array{incident: int, action: int, signal: int, total: int} */
    public array $stats = ['incident' => 0, 'action' => 0, 'signal' => 0, 'total' => 0];

    /** An alert is being snoozed or dismissed. */
    public bool $actingOnAlert = false;

    public ?int $actingAlertId = null;

    public function mount(): void
    {
        $this->loadFromCache();
    }

    public function refresh(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->load());
    }

    protected function load(): void
    {
        $this->resetApiError();

        $this->fetchApi([
            'alerts' => ['/alerts'],
            'stats' => ['/alerts/stats'],
        ], function (array $responses): void {
            if ($responses['alerts'] !== null) {
                $this->levels = collect(array_keys(self::LEVELS))
                    ->mapWithKeys(fn (string $level): array => [$level => array_values($responses['alerts']['levels'][$level] ?? [])])
                    ->all();
            }

            if ($responses['stats'] !== null) {
                $this->stats = array_merge($this->stats, $responses['stats']['stats'] ?? []);
                LocalState::current()->update(['unread_alert_count' => $this->stats['total']]);
            }
        });
    }

    public function setLevelFilter(?string $level): void
    {
        $this->levelFilter = array_key_exists((string) $level, self::LEVELS) && $this->levelFilter !== $level ? $level : null;
    }

    /**
     * The counter tiles, in the Bento colour rhythm (ink, lime, coral, cream).
     *
     * @return list<array{key: string, label: string, count: int, active: bool}>
     */
    public function statTiles(): array
    {
        return [
            ['key' => 'total', 'label' => 'Ouvertes', 'count' => $this->stats['total'], 'active' => $this->levelFilter === null],
            ...collect(self::LEVELS)->map(fn (array $level, string $key): array => [
                'key' => $key,
                'label' => $level['label'],
                'count' => $this->stats[$key] ?? 0,
                'active' => $this->levelFilter === $key,
            ])->values()->all(),
        ];
    }

    public function pickTile(string $key): void
    {
        $this->setLevelFilter($key === 'total' ? null : $key);
    }

    /**
     * The levels to show under the current filter, each with its non-empty groups.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function visibleLevels(): array
    {
        return collect($this->levels)
            ->filter(fn (array $groups, string $level): bool => $groups !== [] && ($this->levelFilter === null || $this->levelFilter === $level))
            ->all();
    }

    /**
     * Summed estimated impact of the non-muted groups, or null when nothing carries an
     * amount or the groups mix currencies.
     */
    public function totalImpact(): ?float
    {
        $groups = collect($this->levels)->flatten(1)->reject(fn (array $group): bool => (bool) ($group['muted'] ?? false));

        if ($groups->pluck('currency')->filter()->unique()->count() > 1) {
            return null;
        }

        $total = (float) $groups->sum(fn (array $group): float => (float) ($group['impact_amount'] ?? 0));

        return $total > 0 ? $total : null;
    }

    /** The native route handling $item, or null when the app has no such screen. */
    public function screenFor(array $item): ?string
    {
        $path = parse_url((string) ($item['action_url'] ?? ''), PHP_URL_PATH);

        foreach (self::SCREENS as $pattern => $screen) {
            if (is_string($path) && preg_match($pattern, $path)) {
                return preg_replace($pattern, $screen, $path);
            }
        }

        return null;
    }

    public function openItem(int $id): void
    {
        $item = collect($this->levels)->flatten(1)->flatMap(fn (array $group): array => $group['items'] ?? [])->firstWhere('id', $id);
        $screen = $item !== null ? $this->screenFor($item) : null;

        if ($screen !== null) {
            $this->navigate($screen);
        }
    }

    public function snooze(int $id): void
    {
        $this->actOnAlert($id, 'snooze', ['until' => now()->addDays(self::SNOOZE_DAYS)->toIso8601String()], 'Alerte reportée de 7 jours');
    }

    public function dismiss(int $id): void
    {
        $this->actOnAlert($id, 'dismiss', [], 'Alerte ignorée');
    }

    /** @param  array<string, mixed>  $body */
    private function actOnAlert(int $id, string $action, array $body, string $toast): void
    {
        $this->resetApiError();
        $this->actingAlertId = $id;

        $this->sendApi('post', '/alerts/'.$id.'/'.$action, $body, function (?array $result) use ($toast): void {
            $this->actingAlertId = null;

            if ($result !== null) {
                Dialog::toast($result['message'] ?? $toast);
                $this->load();
            }
        }, 'actingOnAlert');
    }

    /** Drawn under a top bar: NativePHP's spinner, not the tab-screen skeleton. */
    protected function skeletonView(): ?string
    {
        return null;
    }

    public function render(): View
    {
        return view('native.alerts');
    }
}
