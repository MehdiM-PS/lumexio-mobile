<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Browser;
use Native\Mobile\Facades\Dialog;

/**
 * Open alerts of the shop, grouped by type under their level (incident, then to handle, then
 * signal), as on the web alerts page. An item can be snoozed for 7 days or dismissed for the
 * team when the member may edit alerts (`dismissible`).
 */
class Alerts extends NativeComponent
{
    use HandlesApiErrors;

    /**
     * Levels in display order, with their French label.
     *
     * @var array<string, string>
     */
    public const LEVEL_LABELS = [
        'incident' => 'Incident',
        'action' => 'À traiter',
        'signal' => 'Signal',
    ];

    private const SNOOZE_DAYS = 7;

    public ?string $levelFilter = null;

    /** @var array<string, list<array<string, mixed>>> */
    public array $levels = ['incident' => [], 'action' => [], 'signal' => []];

    /** @var array{incident: int, action: int, signal: int, total: int} */
    public array $stats = ['incident' => 0, 'action' => 0, 'signal' => 0, 'total' => 0];

    public function mount(): void
    {
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->resetApiError();

        $alertsData = $this->callApi(fn () => app(LumexioApi::class)->get('/alerts'));

        if ($alertsData !== null) {
            $this->levels = collect(array_keys(self::LEVEL_LABELS))
                ->mapWithKeys(fn (string $level): array => [$level => array_values($alertsData['levels'][$level] ?? [])])
                ->all();
        }

        $statsData = $this->callApi(fn () => app(LumexioApi::class)->get('/alerts/stats'));
        $this->stats = array_merge($this->stats, $statsData['stats'] ?? []);
    }

    public function setLevelFilter(?string $level): void
    {
        $this->levelFilter = array_key_exists((string) $level, self::LEVEL_LABELS) ? $level : null;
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
     * Sum of the estimated impact of the non-muted groups, formatted like the API does, or null
     * when nothing carries an amount or the groups mix currencies.
     */
    public function totalImpact(): ?float
    {
        $groups = collect($this->levels)->flatten(1)->reject(fn (array $group): bool => (bool) ($group['muted'] ?? false));
        $currencies = $groups->pluck('currency')->filter()->unique();

        if ($currencies->count() > 1) {
            return null;
        }

        $total = (float) $groups->sum(fn (array $group): float => (float) ($group['impact_amount'] ?? 0));

        return $total > 0 ? $total : null;
    }

    public function impactCurrency(): ?string
    {
        return collect($this->levels)->flatten(1)->pluck('currency')->filter()->first();
    }

    public function openItem(int $id): void
    {
        $item = collect($this->levels)->flatten(1)->flatMap(fn (array $group): array => $group['items'] ?? [])->firstWhere('id', $id);

        if (filled($item['action_url'] ?? null)) {
            Browser::inApp($item['action_url']);
        }
    }

    public function snooze(int $id): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/alerts/'.$id.'/snooze', [
            'until' => now()->addDays(self::SNOOZE_DAYS)->toIso8601String(),
        ]));

        if ($result !== null) {
            Dialog::toast($result['message'] ?? 'Alerte mise en pause');
            $this->refresh();
        }
    }

    public function dismiss(int $id): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/alerts/'.$id.'/dismiss'));

        if ($result !== null) {
            Dialog::toast($result['message'] ?? 'Alerte ignorée');
            $this->refresh();
        }
    }

    public function render(): View
    {
        return view('native.alerts');
    }
}
