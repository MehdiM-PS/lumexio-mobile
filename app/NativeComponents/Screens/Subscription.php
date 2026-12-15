<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Support\Money;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Abonnement: account status, plan and quota usage (GET /billing). Plans,
 * invoices and payment have no API yet — see MISSING_API_ENDPOINTS.md.
 */
#[Lazy]
class Subscription extends NativeComponent
{
    use HandlesApiErrors;

    public array $billing = [];

    public function mount(): void
    {
        $this->resetApiError();

        // The #[Lazy] placeholder covers the wait, so it runs inline.
        $this->fetchInline(fn () => $this->fetchApi(['billing' => ['/billing']], function (array $r): void {
            $this->billing = $r['billing'] ?? [];
        }));
    }

    /** @return array{pill: string, title: string, subtitle: string, locked: bool, trialPercent: int|null} */
    public function hero(): array
    {
        $plan = $this->billing['plan']['name'] ?? null;
        $interval = match ($this->billing['plan']['interval'] ?? null) {
            'year', 'yearly', 'annual' => 'Annuel',
            'month', 'monthly' => 'Mensuel',
            default => null,
        };
        $trialDays = (int) ($this->billing['trial_days_remaining'] ?? 0);

        return match ($this->billing['status'] ?? null) {
            'subscribed' => ['pill' => 'Actif', 'title' => 'Abonné'.($plan ? ' — plan '.$plan : ''), 'subtitle' => $interval ?? 'Abonnement en cours', 'locked' => false, 'trialPercent' => null],
            'trial' => ['pill' => 'Essai', 'title' => 'Essai gratuit', 'subtitle' => $trialDays.' jours restants sur 30', 'locked' => false, 'trialPercent' => (int) round(max(0, 30 - $trialDays) / 30 * 100)],
            default => ['pill' => 'Verrouillé', 'title' => 'Compte verrouillé', 'subtitle' => 'Abonnez-vous pour retrouver l’accès', 'locked' => true, 'trialPercent' => null],
        };
    }

    /** @return list<array{label: string, value: string, max: string, percent: int, warn: bool}> */
    public function usage(): array
    {
        $quotas = $this->billing['quotas'] ?? [];
        $row = fn (string $label, $used, $limit, callable $format) => $used === null ? null : [
            'label' => $label,
            'value' => $format($used),
            'max' => $limit === null ? 'illimité' : $format($limit),
            'percent' => $limit ? (int) min(100, round($used / $limit * 100)) : 0,
            'warn' => $limit && $used / $limit >= 0.8,
        ];
        $count = fn ($value) => number_format((float) $value, 0, ',', ' ');

        return array_values(array_filter([
            $row('Boutiques', $quotas['shop_count'] ?? null, $quotas['shop_limit'] ?? null, $count),
            $row('Chiffre d’affaires (12 derniers mois, toutes boutiques)', isset($quotas['ca_12_months_cents']) ? $quotas['ca_12_months_cents'] / 100 : null, isset($quotas['ca_bracket_max_cents']) ? $quotas['ca_bracket_max_cents'] / 100 : null, fn ($value) => Money::format($value, 0)),
            $row('Utilisateurs', $quotas['seats_used'] ?? null, $quotas['seat_limit'] ?? null, $count),
            $row('Mots-clés SEO suivis', $quotas['seo_keywords_used'] ?? null, $quotas['seo_keyword_quota'] ?? null, $count),
        ]));
    }

    public function render(): View
    {
        return view('native.subscription');
    }
}
