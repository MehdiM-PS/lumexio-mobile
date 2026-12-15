<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\AcceptsIndexedTabChanges;
use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\HasHeaderChrome;
use App\NativeComponents\Concerns\LoadsFromCache;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Ventes › Paniers abandonnés. GET /abandoned-carts/stats is all-time
 * only, so the period's figures and the weekly bars are aggregated here
 * from the cart list (newest first, read until the period start).
 */
#[Lazy]
class AbandonedCarts extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    public const PERIODS = ['week' => '7 j', 'days30' => '30 j', 'month' => 'Ce mois', 'year' => 'Année'];

    public const RECOVERY_RATES = [5, 10, 20];

    /** Static guidance, as in the mockup. */
    public const ACTIONS = [
        'Envoyer une relance e-mail 1 h après l’abandon, puis à 24 h.',
        'Afficher les frais de livraison dès la fiche produit.',
        'Ajouter un paiement express (Apple Pay, PayPal) au panier.',
        'Proposer la livraison offerte dès 60 € d’achat.',
    ];

    private const MAX_PAGES = 10;

    public string $period = 'days30';

    public int $recoveryIndex = 1;

    /** The period's carts: [{total, converted, created_at}]. */
    public array $carts = [];

    /** The period's carts are being fetched in the background. */
    public bool $loading = false;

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
        $this->loadPage(1, $this->periodStart(), []);
    }

    /**
     * Pages are newest first: keep fetching until one reaches the start of
     * the period. ponytail: 10 pages × 100 carts per period; a period-scoped
     * stats endpoint if a shop outgrows it.
     *
     * @param  list<array{total: float, converted: bool, created_at: string}>  $carts
     */
    private function loadPage(int $page, CarbonInterface $start, array $carts): void
    {
        $this->fetchApi(['carts' => ['/abandoned-carts', ['per_page' => 100, 'page' => $page]]], function (array $r) use ($page, $start, $carts): void {
            $response = $r['carts'];
            $reachedStart = false;

            foreach ($response['abandoned_carts'] ?? [] as $cart) {
                $createdAt = filled($cart['cart_created_at'] ?? null) ? Carbon::parse($cart['cart_created_at']) : null;
                if ($createdAt === null || $createdAt->lt($start)) {
                    $reachedStart = $createdAt !== null;

                    continue;
                }
                $carts[] = [
                    'total' => (float) ($cart['total'] ?? 0),
                    'converted' => (bool) ($cart['has_been_converted'] ?? false),
                    'created_at' => $createdAt->toIso8601String(),
                ];
            }

            if ($reachedStart || $page >= self::MAX_PAGES || $page >= ($response['pagination']['last_page'] ?? 1)) {
                $this->carts = $carts;

                return;
            }

            $this->loadPage($page + 1, $start, $carts);
        });
    }

    private function periodStart(): CarbonInterface
    {
        return match ($this->period) {
            'week' => today()->subDays(6),
            'month' => today()->startOfMonth(),
            'year' => today()->startOfYear(),
            default => today()->subDays(29),
        };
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

    public function setRecovery(int $index): void
    {
        $this->recoveryIndex = $index;
    }

    /** @return array{total: int, ordered: int, abandoned: int, rate: int, lost: float, average: float} */
    public function summary(): array
    {
        $total = count($this->carts);
        $abandoned = array_values(array_filter($this->carts, fn (array $cart) => ! $cart['converted']));
        $lost = array_sum(array_column($abandoned, 'total'));

        return [
            'total' => $total,
            'ordered' => $total - count($abandoned),
            'abandoned' => count($abandoned),
            'rate' => $total > 0 ? (int) round(count($abandoned) / $total * 100) : 0,
            'lost' => $lost,
            'average' => count($abandoned) > 0 ? $lost / count($abandoned) : 0,
        ];
    }

    /** @return array{label: string, soft: string, fg: string, dot: string} */
    public function level(int $rate): array
    {
        return match (true) {
            $rate >= 50 => ['label' => 'Élevé', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive'],
            $rate >= 25 => ['label' => 'À surveiller', 'soft' => 'warning-soft', 'fg' => 'warning-fg', 'dot' => 'warning'],
            default => ['label' => 'Correct', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success'],
        };
    }

    /**
     * Last 8 ISO weeks: ordered/abandoned bar heights (pt, 130pt track) and
     * the lost value for the dashed overlay.
     *
     * @return list<array{label: string, height: int, abandonedHeight: int, lost: float}>
     */
    public function weeks(): array
    {
        $weeks = collect($this->carts)
            ->groupBy(fn (array $cart) => Carbon::parse($cart['created_at'])->format('o-W'))
            ->sortKeys()
            ->take(-8);
        $max = max(1, (int) $weeks->map->count()->max());

        return $weeks->map(function ($carts, string $key) use ($max) {
            $abandoned = $carts->where('converted', false);
            $height = (int) round($carts->count() / $max * 126);

            return [
                'label' => 'S'.(int) substr($key, 5),
                'height' => max(2, $height),
                'abandonedHeight' => $carts->count() > 0 ? (int) round($abandoned->count() / $carts->count() * $height) : 0,
                'lost' => round($abandoned->sum('total'), 2),
            ];
        })->values()->all();
    }

    public function render(): View
    {
        return view('native.abandoned-carts');
    }
}
