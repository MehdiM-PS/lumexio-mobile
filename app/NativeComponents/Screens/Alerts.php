<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class Alerts extends NativeComponent
{
    use HandlesApiErrors;

    /**
     * French label for every backend alert `type` slug, in display order.
     * Kept here (rather than trusting the currently-loaded page) because the
     * type filter must always offer the full 8-type set, even when the
     * current result page — possibly itself type-filtered — doesn't contain
     * every type.
     *
     * @var array<string, string>
     */
    private const TYPE_LABELS = [
        'stock_low' => 'Stock bas',
        'order_stuck' => 'Commande bloquée',
        'sales_drop' => 'Baisse des ventes',
        'negative_margin' => 'Marge négative',
        'seo_position_drop' => 'Baisse de position SEO',
        'supplier_order_stale' => 'Commande fournisseur en retard',
        'pattern_detected' => 'Anomalie détectée',
        'churn_spike' => 'Pic de churn',
    ];

    private const TYPE_FILTER_ALL_LABEL = 'Tous les types';

    public ?string $severityFilter = null;

    public ?string $typeFilter = null;

    public ?bool $unreadOnly = null;

    public array $alerts = [];

    public array $stats = ['total' => 0, 'unread' => 0, 'critical_unread' => 0, 'today' => 0];

    /** Client-side "Aujourd’hui" tile filter — the API has no date filter. */
    public bool $todayOnly = false;

    public bool $confirmingDelete = false;

    /** Theme tones per severity. */
    public const SEVERITIES = [
        'critical' => ['label' => 'Critique', 'dot' => 'destructive', 'soft' => 'danger-soft', 'fg' => 'danger-fg'],
        'warning' => ['label' => 'Attention', 'dot' => 'warning', 'soft' => 'warning-soft', 'fg' => 'warning-fg'],
        'info' => ['label' => 'Info', 'dot' => 'primary', 'soft' => 'primary-soft', 'fg' => 'primary-fg'],
    ];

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

        $query = array_filter([
            'severity' => $this->severityFilter,
            'type' => $this->typeFilter,
            'is_read' => $this->unreadOnly !== null ? ! $this->unreadOnly : null,
        ], fn ($v) => $v !== null);

        $alertsData = $this->callApi(fn () => app(LumexioApi::class)->get('/alerts', array_merge($query, ['per_page' => 50])));
        $this->alerts = $alertsData['alerts'] ?? [];

        $statsData = $this->callApi(fn () => app(LumexioApi::class)->get('/alerts/stats'));
        $this->stats = $statsData['stats'] ?? $this->stats;
        LocalState::current()->update(['unread_alert_count' => $this->stats['unread'] ?? 0]);
    }

    /**
     * `$selected` is the chip's emitted on_change value, appended by the
     * dispatcher after the callback's own args. Each severity is its own
     * independent `<chip>` (no shared native:model group exists for
     * chips), so switching severities fires this callback twice: once
     * with `selected: true` from the tapped chip, and once with
     * `selected: false` from the previously-active chip's own echo when
     * the re-render pushes its new, deselected value back down to it.
     * Without this guard, that `false` echo would blindly reassign
     * $severityFilter back to that chip's own value, fighting the
     * just-made selection in an oscillating loop.
     */
    public function setSeverityFilter(?string $severity, bool $selected = true): void
    {
        if (! $selected) {
            return;
        }

        $this->severityFilter = $severity;
        $this->refresh();
    }

    /**
     * The `<select>` element's `on_change` fires the label the merchant
     * picked (Select has no separate value/label pair — see
     * vendor/nativephp/mobile-ui/src/Elements/Select.php), so this maps it
     * back to the backend's `type` slug via TYPE_LABELS before refreshing.
     */
    public function setTypeFilter(string $label): void
    {
        $this->typeFilter = $label === self::TYPE_FILTER_ALL_LABEL
            ? null
            : (array_search($label, self::TYPE_LABELS, true) ?: null);

        $this->refresh();
    }

    /** @return list<string> */
    public function typeFilterOptions(): array
    {
        return [self::TYPE_FILTER_ALL_LABEL, ...array_values(self::TYPE_LABELS)];
    }

    public function typeFilterValue(): string
    {
        return $this->typeFilter !== null
            ? (self::TYPE_LABELS[$this->typeFilter] ?? self::TYPE_FILTER_ALL_LABEL)
            : self::TYPE_FILTER_ALL_LABEL;
    }

    public function toggleUnreadOnly(): void
    {
        $this->unreadOnly = $this->unreadOnly === true ? null : true;
        $this->refresh();
    }

    public function markAsRead(int $id): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/alerts/'.$id.'/read'));

        if ($result !== null) {
            $this->alerts = collect($this->alerts)
                ->map(fn ($a) => $a['id'] === $id ? array_merge($a, ['is_read' => true]) : $a)
                ->values()
                ->all();
        }
    }

    public function markAllAsRead(): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/alerts/read-all'));

        if ($result !== null) {
            $this->refresh();
        }
    }

    /**
     * Bound to the "Supprimer les alertes lues" button. This is a hard,
     * irreversible delete of every read alert for the shop (mirrors web's
     * `wire:confirm`-gated version of the same action), so it must never
     * fire from a single tap — only deleteRead() itself calls the API, and
     * only from the destructive button's callback below.
     */
    public function confirmDeleteRead(): void
    {
        $this->confirmingDelete = true;
    }

    public function cancelDeleteRead(): void
    {
        $this->confirmingDelete = false;
    }

    public function deleteRead(): void
    {
        $this->resetApiError();

        $this->confirmingDelete = false;
        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/alerts/delete-read'));

        if ($result !== null) {
            $this->refresh();
        }
    }

    /** Stat tiles: Total, Non lues, Critiques, Aujourd’hui — each a filter shortcut. */
    public function statTiles(): array
    {
        return [
            ['key' => 'total', 'label' => 'Total', 'count' => $this->stats['total'] ?? 0, 'tone' => 'on-surface', 'active' => $this->severityFilter === null && $this->unreadOnly === null && ! $this->todayOnly],
            ['key' => 'unread', 'label' => 'Non lues', 'count' => $this->stats['unread'] ?? 0, 'tone' => 'primary-fg', 'active' => $this->unreadOnly === true && $this->severityFilter === null],
            ['key' => 'critical', 'label' => 'Critiques', 'count' => $this->stats['critical_unread'] ?? 0, 'tone' => 'danger-fg', 'active' => $this->unreadOnly === true && $this->severityFilter === 'critical'],
            ['key' => 'today', 'label' => 'Aujourd’hui', 'count' => $this->stats['today'] ?? 0, 'tone' => 'on-surface', 'active' => $this->todayOnly],
        ];
    }

    public function pickTile(string $tile): void
    {
        [$this->severityFilter, $this->unreadOnly, $this->todayOnly] = match ($tile) {
            'unread' => [null, true, false],
            'critical' => ['critical', true, false],
            'today' => [null, null, ! $this->todayOnly],
            default => [null, null, false],
        };
        $this->refresh();
    }

    /** @return list<array<string, mixed>> */
    public function rows(): array
    {
        return collect($this->alerts)
            ->filter(fn (array $alert) => ! $this->todayOnly || Carbon::parse($alert['created_at'])->setTimezone(config('app.timezone'))->isToday())
            ->map(fn (array $alert) => $alert + [
                'tone' => self::SEVERITIES[$alert['severity']] ?? self::SEVERITIES['info'],
                'date' => Carbon::parse($alert['created_at'])->setTimezone(config('app.timezone'))->format('d/m/Y H:i'),
                'label' => $alert['type_label'] ?? (self::TYPE_LABELS[$alert['type']] ?? $alert['type']),
            ])
            ->values()
            ->all();
    }

    public function isFiltered(): bool
    {
        return $this->severityFilter !== null || $this->typeFilter !== null || $this->unreadOnly !== null || $this->todayOnly;
    }

    public function readCount(): int
    {
        return max(0, ($this->stats['total'] ?? 0) - ($this->stats['unread'] ?? 0));
    }

    public function render(): View
    {
        return view('native.alerts');
    }
}
