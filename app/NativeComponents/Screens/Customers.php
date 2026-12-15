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
 * Ventes › Clients: RFM segments with each one's retention plan, VIPs gone
 * quiet, and the churn-risk list. Segment counts/revenue come from
 * GET /segments/stats, VIP customers from GET /segments/vip/customers,
 * churn from GET /churn (all plan-gated: 403 shows the locked state).
 */
#[Lazy]
class Customers extends NativeComponent
{
    use AcceptsIndexedTabChanges;
    use HandlesApiErrors;
    use HasHeaderChrome;
    use LoadsFromCache;

    /**
     * Segment presentation and retention plan — the copy mirrors the web
     * app's lang/fr/analytics.php `segments_desc_*` / `segments_reco_*`.
     *
     * @var array<string, array{label: string, color: string, description: string, plan: list<string>, channels: list<string>, frequency: string}>
     */
    public const SEGMENTS = [
        'vip' => ['label' => 'VIP', 'color' => '#6F8A14', 'description' => 'Clients à forte valeur, achats fréquents et récents.',
            'plan' => ['Programme de fidélité exclusif avec avantages premium', 'Accès anticipé aux nouveaux produits', 'Offres personnalisées basées sur l’historique d’achat'],
            'channels' => ['Email personnalisé', 'Appel téléphonique', 'SMS exclusif'], 'frequency' => 'Hebdomadaire'],
        'loyal' => ['label' => 'Fidèles', 'color' => '#1C86B8', 'description' => 'Commandent régulièrement, panier un peu plus faible que les VIP.',
            'plan' => ['Programme de parrainage avec récompenses', 'Points de fidélité doublés', 'Newsletters avec contenus exclusifs'],
            'channels' => ['Email', 'SMS'], 'frequency' => 'Bi-mensuelle'],
        'potential' => ['label' => 'Potentiels', 'color' => '#7B5FD0', 'description' => 'Clients récents avec un bon panier, pas encore réguliers.',
            'plan' => ['Cross-selling de produits complémentaires', 'Offres incitatives pour augmenter le panier moyen', 'Témoignages et avis de clients VIP'],
            'channels' => ['Email', 'Retargeting'], 'frequency' => 'Mensuelle'],
        'new' => ['label' => 'Nouveaux', 'color' => '#B8860B', 'description' => 'Une seule commande, passée récemment.',
            'plan' => ['Séquence de bienvenue avec conseils d’utilisation', 'Offre de première commande attractive', 'Demande d’avis après premier achat'],
            'channels' => ['Email automatisé', 'SMS de bienvenue'], 'frequency' => 'Première semaine'],
        'at_risk' => ['label' => 'À risque', 'color' => '#E8553A', 'description' => 'Bons clients qui n’ont pas commandé depuis longtemps.',
            'plan' => ['Campagne de réactivation urgente', 'Offre spéciale « On vous a manqué »', 'Enquête de satisfaction pour comprendre l’absence'],
            'channels' => ['Email de réactivation', 'SMS', 'Retargeting'], 'frequency' => 'Immédiate puis hebdomadaire'],
        'lost' => ['label' => 'Perdus', 'color' => '#D03F86', 'description' => 'Aucune commande depuis très longtemps.',
            'plan' => ['Offre de reconquête importante (−20 % à −30 %)', 'Email « Dernière chance » avec urgence', 'Enquête pour comprendre les raisons du départ'],
            'channels' => ['Email', 'Courrier postal'], 'frequency' => 'Unique avec rappel'],
        'inactive' => ['label' => 'Inactifs', 'color' => '#9C9786', 'description' => 'Comptes sans commande ou très peu engagés.',
            'plan' => ['Analyse approfondie recommandée', 'Contenu inspirant', 'Désinscription propre'],
            'channels' => ['Email'], 'frequency' => 'Mensuelle'],
    ];

    /** Plan step tags: Immédiat / Court terme / Long terme. */
    public const PLAN_STEPS = [
        ['when' => 'Immédiat', 'soft' => 'danger-soft', 'fg' => 'danger-fg'],
        ['when' => 'Court terme', 'soft' => 'warning-soft', 'fg' => 'warning-fg'],
        ['when' => 'Long terme', 'soft' => 'primary-soft', 'fg' => 'primary-fg'],
    ];

    public const VIP_DAYS = [14, 30, 60, 90];

    public const RISKS = [
        'all' => ['label' => 'Tous les risques', 'dot' => 'line-strong', 'fg' => 'on-surface'],
        'high' => ['label' => 'Élevé', 'dot' => 'destructive', 'fg' => 'danger-fg'],
        'medium' => ['label' => 'Modéré', 'dot' => 'warning', 'fg' => 'warning-fg'],
        'low' => ['label' => 'Faible', 'dot' => 'success', 'fg' => 'success-fg'],
    ];

    /** Null when the plan excludes RFM segments (403). */
    public ?array $segmentStats = null;

    public array $customerStats = [];

    public array $vipCustomers = [];

    public ?array $churn = null;

    public string $selectedSegment = 'vip';

    public int $vipDaysIndex = 1;

    public string $risk = 'all';

    public bool $locked = false;

    /** The churn list of the picked risk is being fetched. */
    public bool $loadingChurn = false;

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
            'segments' => ['/segments/stats'],
            'stats' => ['/customers/stats'],
            'vip' => ['/segments/vip/customers', ['per_page' => 100]],
            'churn' => $this->churnRequest(),
        ], function (array $r): void {
            if (isset($r['segments']['denied']) || isset($r['vip']['denied'])) {
                $this->locked = true;
            }

            $this->segmentStats = isset($r['segments']['denied']) ? null : $r['segments'];
            $this->customerStats = $r['stats']['stats'] ?? [];
            $this->vipCustomers = $r['vip']['customers'] ?? [];
            $this->churn = $r['churn'];

            $first = collect($this->segmentStats['segments'] ?? [])->sortByDesc('customers_count')->first();
            if ($first && ! collect($this->segmentStats['segments'])->contains('name', $this->selectedSegment)) {
                $this->selectedSegment = $first['name'];
            }
        }, whenDenied: [
            // Segments, VIPs and churn are paid features: the screen shows its locked state instead.
            'segments' => ['denied' => true],
            'vip' => ['denied' => true],
            'churn' => null,
        ]);
    }

    /** @return array{0: string, 1: array<string, string>} */
    private function churnRequest(): array
    {
        return ['/churn', array_filter(['risk' => $this->risk === 'all' ? null : $this->risk])];
    }

    private function loadChurn(): void
    {
        $this->fetchApi(
            ['churn' => $this->churnRequest()],
            fn (array $r) => $this->churn = $r['churn'],
            'loadingChurn',
            whenDenied: ['churn' => null],
        );
    }

    public function selectSegment(string $segment): void
    {
        $this->selectedSegment = $segment;
    }

    public function setVipDays(int $index): void
    {
        $this->vipDaysIndex = $index;
    }

    public function setRisk(string $risk): void
    {
        $this->risk = $risk;
        $this->loadChurn();
    }

    /** @return list<array{label: string, value: string, hint: string}> */
    public function kpis(): array
    {
        $summary = $this->churn['summary'] ?? [];

        return [
            ['label' => 'Clients segmentés', 'value' => number_format((int) ($this->segmentStats['total_customers'] ?? 0), 0, ',', ' '), 'hint' => 'Dans la dernière analyse RFM'],
            ['label' => 'Clients actifs', 'value' => number_format((int) ($this->customerStats['active_customers'] ?? 0), 0, ',', ' '), 'hint' => 'Sur '.number_format((int) ($this->customerStats['total_customers'] ?? 0), 0, ',', ' ').' clients'],
            ['label' => 'Risque élevé', 'value' => number_format((int) ($summary['high_risk'] ?? 0), 0, ',', ' '), 'hint' => 'Clients susceptibles de partir'],
            ['label' => 'Newsletter', 'value' => number_format((int) ($this->customerStats['newsletter_subscribers'] ?? 0), 0, ',', ' '), 'hint' => 'Abonnés joignables par email'],
        ];
    }

    /** @return list<array{key: string, label: string, color: string, count: string, percent: string}> */
    public function segmentCards(): array
    {
        $stats = collect($this->segmentStats['segments'] ?? [])->keyBy('name');

        return collect(self::SEGMENTS)
            ->filter(fn (array $segment, string $key) => $stats->has($key))
            ->map(fn (array $segment, string $key) => [
                'key' => $key,
                'label' => $segment['label'],
                'color' => $segment['color'],
                'count' => number_format((int) $stats[$key]['customers_count'], 0, ',', ' '),
                'percent' => number_format((float) ($stats[$key]['percentage'] ?? 0), 0, ',', ' ').' %',
            ])
            ->values()
            ->all();
    }

    /** The selected segment's detail card. */
    public function currentSegment(): ?array
    {
        $stats = collect($this->segmentStats['segments'] ?? [])->firstWhere('name', $this->selectedSegment);

        if (! $stats) {
            return null;
        }

        $segment = self::SEGMENTS[$this->selectedSegment] ?? self::SEGMENTS['inactive'];

        return $segment + [
            'count' => number_format((int) $stats['customers_count'], 0, ',', ' '),
            'metrics' => [
                ['label' => 'Dépense moyenne', 'value' => Money::format($stats['avg_spent'] ?? 0, 0)],
                ['label' => 'CA total', 'value' => Money::format($stats['total_revenue'] ?? 0, 0)],
                ['label' => 'Part des clients', 'value' => number_format((float) ($stats['percentage'] ?? 0), 1, ',', ' ').' %'],
                ['label' => 'Clients', 'value' => number_format((int) $stats['customers_count'], 0, ',', ' ')],
            ],
            'steps' => array_map(fn (string $what, int $i) => self::PLAN_STEPS[$i] + ['what' => $what], $segment['plan'], array_keys($segment['plan'])),
        ];
    }

    /** VIPs whose last order is older than the selected threshold, quietest first. */
    public function quietVips(): array
    {
        $threshold = self::VIP_DAYS[$this->vipDaysIndex];

        return collect($this->vipCustomers)
            ->filter(fn (array $customer) => filled($customer['last_order_at'] ?? null))
            ->map(function (array $customer) {
                $last = Carbon::parse($customer['last_order_at']);
                $name = trim(($customer['firstname'] ?? '').' '.($customer['lastname'] ?? '')) ?: ($customer['email'] ?? '');

                return [
                    'id' => $customer['id'],
                    'name' => $name,
                    'initials' => mb_strtoupper(mb_substr($customer['firstname'] ?? $name, 0, 1).mb_substr($customer['lastname'] ?? '', 0, 1)),
                    'last' => $last->format('d/m/Y'),
                    'spent' => Money::format($customer['total_spent'] ?? 0, 0),
                    'days' => (int) $last->diffInDays(today()),
                ];
            })
            ->filter(fn (array $customer) => $customer['days'] >= $threshold)
            ->sortByDesc('days')
            ->take(5)
            ->values()
            ->all();
    }

    /** @return list<array{name: string, meta: string, percent: int, risk: string}> */
    public function churnRows(): array
    {
        return collect($this->churn['predictions']['data'] ?? [])
            ->take(5)
            ->map(function (array $prediction) {
                $customer = $prediction['customer'] ?? [];
                $segment = self::SEGMENTS[$prediction['current_segment'] ?? '']['label'] ?? null;

                return [
                    'name' => trim(($customer['firstname'] ?? '').' '.($customer['lastname'] ?? '')) ?: ($customer['email'] ?? 'Client'),
                    'meta' => collect([$segment, Money::format($customer['total_spent'] ?? 0, 0)])->filter()->implode(' · '),
                    'percent' => (int) round((float) $prediction['churn_probability'] * 100),
                    'risk' => array_key_exists($prediction['risk_level'] ?? '', self::RISKS) ? $prediction['risk_level'] : 'medium',
                ];
            })
            ->all();
    }

    public function averageChurn(): ?int
    {
        $average = $this->churn['summary']['avg_churn_probability'] ?? null;

        return $average === null ? null : (int) round($average * 100);
    }

    /** Change of the average churn over the trend window, in points. */
    public function churnTrendDelta(): ?float
    {
        $values = $this->churn['trend']['values'] ?? [];

        return count($values) >= 2 ? round(end($values) - $values[0], 1) : null;
    }

    public function render(): View
    {
        return view('native.customers');
    }
}
