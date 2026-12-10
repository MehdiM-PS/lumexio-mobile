<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use App\Support\Money;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

/**
 * The shop's day at a glance, composed like the web Bento dashboard from one
 * `GET /dashboard/summary` call. Every block is null when the member's role cannot read its
 * page, and the screen then simply leaves that tile out.
 */
class Dashboard extends NativeComponent
{
    use HandlesApiErrors;

    /**
     * Hour of day (the web dashboard's `DashboardPage::DAY_SWITCH_HOUR`) at which the default
     * day switches from yesterday to today: before it, today's figures are too partial. A day
     * the merchant picks is kept until the calendar day changes, as on the web.
     */
    private const int DAY_SWITCH_HOUR = 14;

    /** @var array<string, mixed>|null */
    public ?array $metrics = null;

    public array $chartLabels = [];

    public array $chartRevenue = [];

    public ?int $selectedBarIndex = null;

    public bool $loading = true;

    public ?string $syncStatus = null;

    public ?string $syncError = null;

    /** 0 = today, 1 = yesterday. */
    public int $dayScope = 0;

    /** @var array<string, mixed>|null */
    public ?array $widgets = null;

    /** @var list<array<string, mixed>>|null */
    public ?array $topProducts = null;

    /** @var array{synthesis: ?string, items: list<array<string, mixed>>}|null */
    public ?array $insights = null;

    /** @var array{name: string, days: int}|null */
    public ?array $nextEvent = null;

    /** @var list<float>|null */
    public ?array $hourlyRevenue = null;

    public ?float $revenueAtRisk = null;

    /** @var list<array<string, mixed>>|null */
    public ?array $goals = null;

    public ?string $firstName = null;

    public function mount(): void
    {
        $state = LocalState::current();

        $this->dayScope = $state->dashboard_day_scope !== null && $state->dashboard_day_scope_on?->isToday()
            ? $state->dashboard_day_scope
            : (now()->hour < self::DAY_SWITCH_HOUR ? 1 : 0);

        $this->refresh();
    }

    public function dayScopeValue(): string
    {
        return $this->dayScope === 1 ? 'yesterday' : 'today';
    }

    public function setDayScope(int $index): void
    {
        $this->dayScope = $index === 1 ? 1 : 0;

        LocalState::current()->update([
            'dashboard_day_scope' => $this->dayScope,
            'dashboard_day_scope_on' => today(),
        ]);

        $this->refresh();
    }

    public function refresh(): void
    {
        $this->loading = true;
        $this->resetApiError();
        $this->selectedBarIndex = null;

        $summary = $this->callApi(fn () => app(LumexioApi::class)->get('/dashboard/summary', ['day' => $this->dayScopeValue()]));

        $this->loading = false;

        if ($summary === null) {
            return;
        }

        $this->metrics = $summary['metrics'] ?? null;
        $this->widgets = $summary['widgets'] ?? null;
        $this->insights = $summary['insights'] ?? null;
        $this->topProducts = $summary['top_products'] ?? null;
        $this->chartLabels = $summary['charts']['revenue_margin']['labels'] ?? [];
        $this->chartRevenue = array_map('floatval', $summary['charts']['revenue_margin']['revenue'] ?? []);
        $this->nextEvent = $summary['status']['next_event'] ?? null;
        $this->hourlyRevenue = isset($summary['hourly_revenue']) ? array_map('floatval', $summary['hourly_revenue']) : null;
        $this->revenueAtRisk = isset($summary['revenue_at_risk']) ? (float) $summary['revenue_at_risk'] : null;
        $this->goals = $summary['goals'] ?? null;
        $this->firstName = $summary['user']['first_name'] ?? null;

        $this->rememberCurrentShop($summary['shops'] ?? null);
    }

    public function dayLabel(): string
    {
        return $this->dayScope === 1 ? 'Hier' : "Aujourd'hui";
    }

    public function formattedRevenuePeriod(): string
    {
        return Money::format($this->metrics['revenue_period'] ?? 0, null, 0);
    }

    public function chartTotal(): float
    {
        return array_sum($this->chartRevenue);
    }

    public function chartAveragePerDay(): float
    {
        return $this->chartRevenue === [] ? 0.0 : $this->chartTotal() / count($this->chartRevenue);
    }

    /**
     * The goal with the most progress to report first, as the web's lead goal tile.
     *
     * @return array<string, mixed>|null
     */
    public function leadGoal(): ?array
    {
        return collect($this->goals ?? [])
            ->first(fn (array $goal): bool => ! ($goal['current_period']['is_upcoming'] ?? false) && ($goal['current_period']['percent'] ?? null) !== null);
    }

    public function barHeight(float $value): int
    {
        $max = max($this->chartRevenue ?: [1]);

        return $max > 0 ? max(4, (int) round(($value / $max) * 72)) : 4;
    }

    public function hourlyBarHeight(float $value): int
    {
        $max = max($this->hourlyRevenue ?: [1]);

        return $max > 0 ? max(3, (int) round(($value / $max) * 48)) : 3;
    }

    public function selectBar(int $index): void
    {
        $this->selectedBarIndex = $this->selectedBarIndex === $index ? null : $index;
    }

    public function canSeeForecasts(): bool
    {
        return LocalState::current()->canRead('forecasting');
    }

    public function render(): View
    {
        return view('native.dashboard');
    }

    /**
     * Sync banner of the selected shop, and its currency and permissions kept fresh.
     *
     * @param  list<array<string, mixed>>|null  $shops
     */
    private function rememberCurrentShop(?array $shops): void
    {
        $state = LocalState::current();
        $currentShop = filled($state->shop_id) ? collect($shops ?? [])->firstWhere('id', $state->shop_id) : null;

        $this->syncStatus = $currentShop['sync_status'] ?? null;
        $this->syncError = $currentShop['sync_error'] ?? null;

        if ($currentShop !== null) {
            $state->selectShop($currentShop);
        }
    }
}
