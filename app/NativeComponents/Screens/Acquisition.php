<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Ventes › Acquisition: order coverage, CA per channel per week, the
 * channel list and a per-channel breakdown (campaigns or referring sites),
 * all from GET /acquisition.
 */
#[Lazy]
class Acquisition extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public const PERIODS = ['week' => '7 j', 'days30' => '30 j', 'month' => 'Ce mois', 'year' => 'Année'];

    private const COLORS = ['#6F8A14', '#1C86B8', '#E8553A', '#7B5FD0', '#D03F86', '#B8860B', '#9C9786'];

    /** Channels whose breakdown is by referring site rather than campaign. */
    private const REFERRER_GROUPED = ['referral', 'organic_social', 'organic_search', 'ai'];

    public string $period = 'days30';

    public array $data = ['coverage' => [], 'channels' => [], 'trend' => ['labels' => [], 'datasets' => []], 'consent_signal_missing' => []];

    /** Selected channel key ('' = not tracked), null on the list. */
    public ?string $openChannel = null;

    public array $breakdown = [];

    /** The period's channels are being fetched in the background. */
    public bool $loading = false;

    /** The open channel's breakdown is being fetched. */
    public bool $loadingBreakdown = false;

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

        $this->fetchApi(['acquisition' => ['/acquisition', $this->periodQuery()]], function (array $r): void {
            $this->data = $r['acquisition'] ?? $this->data;

            if ($this->openChannel !== null) {
                $this->loadBreakdown();
            }
        });
    }

    private function periodQuery(): array
    {
        return match ($this->period) {
            'week', 'days30' => [
                'period' => 'custom',
                'start_date' => today()->subDays($this->period === 'week' ? 6 : 29)->toDateString(),
                'end_date' => today()->toDateString(),
            ],
            default => ['period' => $this->period],
        };
    }

    private function loadBreakdown(): void
    {
        if ($this->openChannel === '') {
            $this->breakdown = [];

            return;
        }

        $this->fetchApi(['breakdown' => ['/acquisition', $this->periodQuery() + ['channel' => $this->openChannel]]], function (array $r): void {
            $this->breakdown = $r['breakdown']['breakdown'] ?? [];
        }, 'loadingBreakdown');
    }

    public function setPeriod(int $index): void
    {
        $this->period = array_keys(self::PERIODS)[$index] ?? 'days30';
        $this->load();
    }

    public function periodIndex(): int
    {
        return (int) array_search($this->period, array_keys(self::PERIODS), true);
    }

    public function openChannelDetail(string $channel): void
    {
        $this->openChannel = $channel;
        $this->loadBreakdown();
    }

    public function closeChannel(): void
    {
        $this->openChannel = null;
        $this->breakdown = [];
    }

    private function colorFor(?string $channel, int $index): string
    {
        return $channel === null ? 'line-strong' : (self::COLORS[$index] ?? self::COLORS[6]);
    }

    /** @return list<array<string, mixed>> */
    public function channelRows(): array
    {
        $channels = collect($this->data['channels'] ?? [])->sortByDesc('revenue')->values();
        $max = max(1e-6, (float) $channels->max('revenue'));
        $trackedIndex = 0;

        return $channels->map(function (array $channel) use ($max, &$trackedIndex) {
            $color = $this->colorFor($channel['channel'], $channel['channel'] === null ? 0 : $trackedIndex++);

            return [
                'key' => (string) ($channel['channel'] ?? ''),
                'label' => $channel['label'],
                'color' => $color,
                'revenue' => Money::format($channel['revenue'] ?? 0, 0),
                'share' => number_format((float) ($channel['revenue_share'] ?? 0), 1, ',', ' ').' %',
                'orders' => number_format((int) ($channel['orders'] ?? 0), 0, ',', ' '),
                'bar' => (int) round((float) ($channel['revenue'] ?? 0) / $max * 100),
            ];
        })->all();
    }

    /**
     * Last 8 weeks of CA, stacked by the 4 biggest channels plus the rest.
     *
     * @return list<array{label: string, height: int, parts: list<array{color: string, height: int}>}>
     */
    public function weeks(): array
    {
        $labels = $this->data['trend']['labels'] ?? [];
        $datasets = collect($this->data['trend']['datasets'] ?? [])
            ->sortByDesc(fn (array $dataset) => array_sum($dataset['data']))
            ->values();

        if ($labels === [] || $datasets->isEmpty() || ! preg_match('#^\d{2}/\d{2}$#', $labels[0])) {
            return [];
        }

        $colors = collect($this->channelRows())->pluck('color', 'key');
        $groups = $datasets->take(4)->map(fn (array $dataset) => ['color' => $colors[(string) ($dataset['channel'] ?? '')] ?? 'compare', 'data' => $dataset['data']])->all();
        if ($datasets->count() > 4) {
            $groups[] = ['color' => 'compare', 'data' => array_map(fn (...$values) => array_sum($values), ...$datasets->slice(4)->pluck('data')->all())];
        }

        $weeks = [];
        foreach ($labels as $i => $label) {
            $date = Carbon::createFromFormat('d/m/Y', $label.'/'.today()->year);
            if ($date->isFuture()) {
                $date = $date->subYear();
            }
            $week = 'S'.$date->isoWeek();
            foreach ($groups as $g => $group) {
                $weeks[$week][$g] = ($weeks[$week][$g] ?? 0) + (float) ($group['data'][$i] ?? 0);
            }
        }

        $weeks = array_slice($weeks, -8, null, true);
        $max = max(1e-6, ...array_values(array_map('array_sum', $weeks)));

        return collect($weeks)->map(function (array $totals, string $week) use ($groups, $max) {
            $height = (int) round(array_sum($totals) / $max * 118);

            return [
                'label' => $week,
                'height' => max(2, $height),
                'parts' => collect($totals)->map(fn (float $value, int $g) => [
                    'color' => $groups[$g]['color'],
                    'height' => array_sum($totals) > 0 ? (int) round($value / array_sum($totals) * $height) : 0,
                ])->reverse()->values()->all(),
            ];
        })->values()->all();
    }

    public function selectedChannel(): ?array
    {
        $row = collect($this->channelRows())->firstWhere('key', $this->openChannel);
        $channel = collect($this->data['channels'] ?? [])->first(fn (array $c) => (string) ($c['channel'] ?? '') === $this->openChannel);

        if (! $row || ! $channel) {
            return null;
        }

        return $row + [
            'isMeta' => $this->openChannel === 'meta_ads',
            'dimension' => match (true) {
                $this->openChannel === '' => 'Détail',
                in_array($this->openChannel, self::REFERRER_GROUPED, true) => 'Sites référents',
                $this->openChannel === 'affiliate' => 'Affiliés',
                default => 'Campagnes',
            },
            'kpis' => [
                ['label' => 'CA HT', 'value' => $row['revenue']],
                ['label' => 'Part du CA', 'value' => $row['share']],
                ['label' => 'Commandes', 'value' => $row['orders']],
                ['label' => 'Panier moyen', 'value' => Money::format($channel['avg_order_value'] ?? 0, 0)],
                ['label' => 'Nvx clients', 'value' => number_format((float) ($channel['new_customer_share'] ?? 0), 0, ',', ' ').' %'],
                ['label' => 'Marge nette', 'value' => Money::format($channel['margin'] ?? 0, 0)],
            ],
            'rows' => array_map(fn (array $item) => [
                'name' => (string) $item['key'],
                'revenue' => Money::format($item['revenue'] ?? 0, 0),
                'meta' => number_format((int) ($item['orders'] ?? 0), 0, ',', ' ').' commandes · panier '.Money::format($item['avg_order_value'] ?? 0, 0),
            ], array_slice($this->breakdown, 0, 10)),
        ];
    }

    public function render(): View
    {
        return view('native.acquisition');
    }
}
