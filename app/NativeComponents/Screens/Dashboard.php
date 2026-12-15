<?php

namespace App\NativeComponents\Screens;

use App\Icons\AndroidOutlined;
use App\Icons\Ios;
use App\Models\LocalState;
use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Services\PushNotificationService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Events\PushNotification\TokenGenerated;
use Native\Mobile\Facades\PushNotifications;

#[Lazy]
class Dashboard extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    /**
     * Hour of day (matches the web dashboard's `DashboardPage::DAY_SWITCH_HOUR`
     * convention) at which the default day scope switches from yesterday (J-1)
     * to today (J). Before this hour today's figures are too partial to be
     * meaningful, so the app defaults to showing yesterday's complete data —
     * kept identical to web so a merchant sees the same default on both.
     */
    private const int DAY_SWITCH_HOUR = 14;

    /** Null when the member's role can't read the revenue page: the revenue blocks hide. */
    public ?array $metrics = null;

    public bool $loading = false;

    public ?string $syncStatus = null;

    public ?string $syncError = null;

    public int $dayScope = 0;

    public ?array $widgets = null;

    /** {synthesis, items: [{kind, tone, icon, text, link}]}. */
    public ?array $insights = null;

    /** The day's 5 best sellers; null without the revenue page. */
    public ?array $topProducts = null;

    /** GET /dashboard/status — {next_event: {name, days}, last_sync_at}. */
    public array $status = [];

    /** Daily CA over the last 30 days; null without the revenue page. */
    public ?array $revenue30d = null;

    /** Selected day's tax-excluded CA per hour (0–23). */
    public array $hourlyRevenue = [];

    /** Current goals (GET /shops/{shop}/goals), at most two, for the Objectifs card. */
    public array $goals = [];

    /** Stock-depletion stats (critical, out_of_stock, …); null without the stock depletion page. */
    public ?array $stockStats = null;

    /** CA the best-sellers stocking out within 7 days put at risk; null without the stock page. */
    public ?float $threatenedRevenue = null;

    public function mount(): void
    {
        $this->dayScope = now()->hour < self::DAY_SWITCH_HOUR ? 0 : 1;

        $this->loadFromCache();

        PushNotifications::enroll();

        // enroll() is async — TokenGenerated only reaches this screen while
        // it's on the stack. Tab switches remount this screen (mount() runs
        // again each time), so a token that arrived while the user was on
        // another tab would otherwise be lost. getToken() is a synchronous
        // read of whatever's already cached device-side, giving every
        // remount a chance to pick up and register a token missed earlier.
        if (filled($token = PushNotifications::getToken())) {
            $this->handleTokenGenerated($token);
        }
    }

    /**
     * Fires once permission is granted and a device token becomes available.
     * Only registered with the API when the token actually changed, so an
     * unchanged token isn't re-posted every time this screen remounts (e.g.
     * switching tabs back to Accueil).
     */
    #[On(TokenGenerated::class)]
    public function handleTokenGenerated(string $token): void
    {
        if ($token === LocalState::current()->push_token) {
            return;
        }

        $this->callApi(fn () => app(PushNotificationService::class)->register($token));
    }

    public function dayScopeValue(): string
    {
        return $this->dayScope === 1 ? 'today' : 'yesterday';
    }

    public function setDayScope(int $index): void
    {
        $this->dayScope = $index;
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

        $this->fetchApi(['summary' => ['/dashboard/summary', ['day' => $this->dayScopeValue()]]], function (array $r): void {
            if ($r['summary'] !== null) {
                $this->applySummary($r['summary']);
            }
        });
    }

    /** @param  array<string, mixed>  $summary  GET /dashboard/summary */
    private function applySummary(array $summary): void
    {
        $this->currentUser = $summary['user'] ?? $this->currentUser;
        $this->metrics = $summary['metrics'] ?? null;
        $this->widgets = $summary['widgets'] ?? null;
        $this->insights = $summary['insights'] ?? null;
        $this->topProducts = isset($summary['top_products']) ? array_slice($summary['top_products'], 0, 5) : null;
        $this->status = $summary['status'] ?? [];
        $this->revenue30d = $summary['charts']['revenue_margin'] ?? null;
        $this->goals = collect($summary['goals'] ?? [])
            ->reject(fn (array $goal) => $goal['current_period']['is_upcoming'] ?? false)
            ->take(2)
            ->values()
            ->all();
        $this->stockStats = $summary['stock_depletion']['stats'] ?? null;
        $this->threatenedRevenue = isset($summary['revenue_at_risk']) ? (float) $summary['revenue_at_risk'] : null;
        $this->hourlyRevenue = isset($summary['hourly_revenue']) ? array_map('floatval', $summary['hourly_revenue']) : [];

        $this->rememberCurrentShop($summary['shops'] ?? null, $summary['alert_stats'] ?? null);
    }

    /**
     * Sync banner of the selected shop, and its name, currency and page permissions kept fresh.
     *
     * @param  list<array<string, mixed>>|null  $shops
     * @param  array<string, int>|null  $alertStats
     */
    private function rememberCurrentShop(?array $shops, ?array $alertStats): void
    {
        $state = LocalState::current();
        $currentShop = filled($state->shop_id) ? collect($shops ?? [])->firstWhere('id', $state->shop_id) : null;

        $this->syncStatus = $currentShop['sync_status'] ?? null;
        $this->syncError = $currentShop['sync_error'] ?? null;

        if ($currentShop !== null) {
            $state->rememberShop($currentShop);
        }

        if ($alertStats !== null) {
            $state->update(['unread_alert_count' => (int) ($alertStats['total'] ?? 0)]);
        }
    }

    public function criticalStockCount(): int
    {
        return (int) (($this->stockStats ?? [])['critical'] ?? 0);
    }

    /** "Lundi 19 octobre · Sync il y a 4 min". */
    /**
     * The nav bar's subtitle under the large title: the active shop (the
     * shop button in the toolbar switches it) and how fresh its data is.
     */
    public function subtitle(): string
    {
        $shopName = LocalState::current()->active_shop_name ?? 'Aucune boutique';
        $syncedAt = $this->status['last_sync_at'] ?? null;

        return $syncedAt
            ? $shopName.' · Sync '.Carbon::parse($syncedAt)->locale('fr')->diffForHumans(['short' => true])
            : $shopName;
    }

    /** "lun. 19 oct." for the selected day. */
    public function heroDate(): string
    {
        return ($this->dayScope === 1 ? today() : today()->subDay())->locale('fr')->isoFormat('ddd D MMM');
    }

    public function dayWord(): string
    {
        return $this->dayScope === 1 ? 'aujourd’hui' : 'hier';
    }

    /** Hour bar heights in points (max 56, min 3); hours after "now" stay flat. */
    public function hourBars(): array
    {
        $max = max(1.0, ...$this->hourlyRevenue ?: [0.0]);
        $elapsed = $this->dayScope === 1 ? now()->hour + 1 : 24;

        return collect($this->hourlyRevenue ?: array_fill(0, 24, 0.0))
            ->map(fn (float $value, int $hour) => [
                'height' => $hour < $elapsed ? max(3, (int) round($value / $max * 56)) : 3,
                'past' => $hour < $elapsed,
            ])
            ->all();
    }

    /**
     * The 4 KPI tiles: Commandes, Panier moyen, Nvx clients, Cette semaine.
     *
     * @return list<array{label: string, value: string, hint: string, tone: ?string, ios: Ios, android: AndroidOutlined}>
     */
    public function kpis(): array
    {
        $avgChange = $this->widgets['avg_cart_change'] ?? null;
        $weekTrend = $this->widgets['week_trend'] ?? null;

        $kpis = [
            $this->metrics === null ? null : [
                'label' => 'Commandes',
                'value' => number_format((int) ($this->metrics['orders_today'] ?? 0), 0, ',', ' '),
                'hint' => $this->dayWord(),
                'tone' => null,
                'ios' => Ios::Bag, 'android' => AndroidOutlined::ShoppingBag,
            ],
            ($this->widgets['avg_cart'] ?? null) === null ? null : [
                'label' => 'Panier moyen',
                'value' => Money::format($this->widgets['avg_cart'] ?? 0),
                'hint' => $avgChange === null ? $this->dayWord() : $this->signedPercent($avgChange).' vs '.$this->comparisonDayLabel(),
                'tone' => $avgChange === null ? null : ($avgChange >= 0 ? 'success' : 'danger'),
                'ios' => Ios::CartCircle, 'android' => AndroidOutlined::ShoppingCart,
            ],
            ($this->widgets['new_customers'] ?? null) === null ? null : [
                'label' => 'Nvx clients',
                'value' => number_format((int) ($this->widgets['new_customers'] ?? 0), 0, ',', ' '),
                'hint' => $this->dayWord(),
                'tone' => null,
                'ios' => Ios::PersonBadgePlus, 'android' => AndroidOutlined::PersonAdd,
            ],
            ($this->widgets['week_revenue'] ?? null) === null ? null : [
                'label' => 'Cette semaine',
                'value' => Money::format($this->widgets['week_revenue'] ?? 0, 0),
                'hint' => $weekTrend === null ? '' : $this->signedPercent($weekTrend).' vs sem. préc.',
                'tone' => $weekTrend === null ? null : ($weekTrend >= 0 ? 'success' : 'danger'),
                'ios' => Ios::Calendar, 'android' => AndroidOutlined::CalendarMonth,
            ],
            ...$this->adKpis(),
        ];

        return array_values(array_filter($kpis));
    }

    /**
     * Ad spend and profit after ads over the last 7 full days, when an ad account is connected.
     *
     * @return list<array{label: string, value: string, hint: string, tone: ?string, ios: Ios, android: AndroidOutlined}>
     */
    private function adKpis(): array
    {
        $ads = $this->widgets['ads'] ?? null;

        if (! is_array($ads)) {
            return [];
        }

        $spendChange = $ads['ad_spend_change'] ?? null;
        $profitChange = $ads['profit_after_ads_change'] ?? null;
        $profit = (float) ($ads['profit_after_ads'] ?? 0);

        return [
            [
                'label' => 'Pub · 7 j',
                'value' => Money::format($ads['ad_spend'] ?? 0, 0),
                'hint' => $spendChange === null ? '7 derniers jours' : $this->signedPercent($spendChange).' vs 7 j préc.',
                'tone' => null,
                'ios' => Ios::Megaphone, 'android' => AndroidOutlined::Campaign,
            ],
            [
                'label' => 'Profit après pub',
                'value' => Money::format($profit, 0),
                'hint' => $profitChange === null ? '7 derniers jours' : $this->signedPercent($profitChange).' vs 7 j préc.',
                'tone' => $profit >= 0 ? 'success' : 'danger',
                'ios' => Ios::EurosignCircle, 'android' => AndroidOutlined::EuroSymbol,
            ],
        ];
    }

    /** "dim. dernier" — same weekday last week, which avg_cart_comparison is measured against. */
    private function comparisonDayLabel(): string
    {
        return ($this->dayScope === 1 ? today() : today()->subDay())->locale('fr')->isoFormat('ddd').' dernier';
    }

    private function signedPercent(float|int $value): string
    {
        return ($value >= 0 ? '+' : '−').number_format(abs((float) $value), 1, ',', ' ').' %';
    }

    /**
     * Insight items grouped as the mockup's "Comprendre" / "Agir" blocks.
     *
     * @return list<array{title: string, items: list<array<string, mixed>>}>
     */
    public function insightGroups(): array
    {
        $tones = [
            'positive' => ['kind' => 'Tendance positive', 'soft' => 'success-soft', 'fg' => 'success-fg'],
            'negative' => ['kind' => 'Tendance négative', 'soft' => 'danger-soft', 'fg' => 'danger-fg'],
            'warning' => ['kind' => 'Point d’attention', 'soft' => 'warning-soft', 'fg' => 'warning-fg'],
            'info' => ['kind' => 'Information', 'soft' => 'primary-soft', 'fg' => 'primary-fg'],
        ];
        $icons = [
            'trend' => [Ios::ArrowUpRight, AndroidOutlined::TrendingUp],
            'stockout' => [Ios::ExclamationmarkTriangle, AndroidOutlined::Warning],
            'anomaly' => [Ios::Bolt, AndroidOutlined::Bolt],
            'event' => [Ios::Calendar, AndroidOutlined::CalendarMonth],
            'goal' => [Ios::Flag, AndroidOutlined::Flag],
            'record' => [Ios::Trophy, AndroidOutlined::EmojiEvents],
        ];

        return collect(['understand' => 'Comprendre', 'act' => 'Agir'])
            ->map(fn (string $title, string $kind) => [
                'title' => $title,
                'items' => collect($this->insights['items'] ?? [])
                    ->where('kind', $kind)
                    ->values()
                    ->map(function (array $item, int $index) use ($tones, $icons, $kind) {
                        $tone = $tones[$item['tone'] ?? 'info'] ?? $tones['info'];
                        [$ios, $android] = ($item['tone'] ?? null) === 'negative' && ($item['icon'] ?? null) === 'trend'
                            ? [Ios::ArrowDownRight, AndroidOutlined::TrendingDown]
                            : ($icons[$item['icon'] ?? ''] ?? $icons['anomaly']);

                        return $tone + [
                            'id' => "{$kind}-{$index}",
                            'text' => $item['text'] ?? '',
                            'ios' => $ios,
                            'android' => $android,
                        ];
                    })
                    ->all(),
            ])
            ->filter(fn (array $group) => $group['items'] !== [])
            ->values()
            ->all();
    }

    public function openInsight(string $id): void
    {
        [$kind, $index] = explode('-', $id);
        $item = collect($this->insights['items'] ?? [])->where('kind', $kind)->values()->get((int) $index);
        $link = $item['link'] ?? [];

        $this->navigate(match ($link['type'] ?? null) {
            'product' => filled($link['id'] ?? null) ? "/stock/item/product/{$link['id']}" : '/stock',
            'restock' => '/stock/restock',
            'goals' => '/sales/goals',
            'events' => '/forecasts',
            default => '/sales',
        });
    }

    /** Thumbnail tint cycle for the top-5 rows, as in the mockup. */
    public function thumbTone(int $rank): string
    {
        return ['warning-soft', 'primary-soft', 'info-soft', 'success-soft', 'surface-variant'][$rank % 5];
    }

    public function initials(string $name): string
    {
        $words = array_values(array_filter(preg_split('/[\s\-—]+/u', $name) ?: [], fn ($word) => mb_strlen($word) > 1 || ctype_alpha($word)));

        return mb_strtoupper(mb_substr($words[0] ?? $name, 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    public function revenue30dTotal(): float
    {
        return (float) array_sum(($this->revenue30d ?? [])['revenue'] ?? []);
    }

    /** Five evenly spaced date ticks under the 30-day curve. */
    public function revenue30dTicks(): array
    {
        $labels = ($this->revenue30d ?? [])['labels'] ?? [];
        $last = count($labels) - 1;

        return $last < 1 ? $labels : array_map(fn (int $i) => $labels[(int) round($i * $last / 4)], range(0, 4));
    }

    /** @return array{month: string, day: string, name: string, in: string}|null */
    public function nextEvent(): ?array
    {
        $event = $this->status['next_event'] ?? null;

        if (! $event) {
            return null;
        }

        $date = today()->addDays((int) $event['days']);

        return [
            'month' => mb_strtoupper($date->locale('fr')->isoFormat('MMM')),
            'day' => $date->format('j'),
            'name' => $event['name'],
            'in' => match (true) {
                $event['days'] <= 0 => 'aujourd’hui',
                $event['days'] === 1 => 'demain',
                default => "dans {$event['days']} jours",
            },
        ];
    }

    public function render(): View
    {
        return view('native.dashboard');
    }
}
