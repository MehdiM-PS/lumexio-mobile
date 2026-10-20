<?php

use App\NativeComponents\Screens\Subscription;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function fakeBilling(array $overrides = []): void
{
    Http::fake(['*/billing*' => Http::response(array_replace_recursive([
        'status' => 'subscribed', 'trial_days_remaining' => 0, 'plan' => ['key' => 'pilotage', 'name' => 'Pilotage', 'interval' => 'month'],
        'billing_provider' => 'stripe', 'plan_selection_url' => null,
        'quotas' => ['shop_limit' => 5, 'shop_count' => 3, 'seat_limit' => 10, 'seats_used' => 9, 'seo_keyword_quota' => 100, 'seo_keywords_used' => 38, 'ca_bracket_max_cents' => 80000000, 'ca_12_months_cents' => 51290000],
    ], $overrides), 200)]);
}

it('shows the subscription status and quota usage', function () {
    fakeBilling();

    Native::visit('/subscription')
        ->assertNavTitle('Abonnement')
        ->assertSee('Actif')
        ->assertSee('Abonné — plan Pilotage')
        ->assertSee('Mensuel')
        ->assertSee('Boutiques')
        ->assertSee('512 900 €')
        ->assertSee('Utilisateurs');
});

it('shows the trial progress', function () {
    fakeBilling(['status' => 'trial', 'trial_days_remaining' => 13, 'plan' => null]);

    Native::test(Subscription::class)->assertSee('Essai gratuit')->assertSee('13 jours restants sur 30');
});

it('shows the locked state', function () {
    fakeBilling(['status' => 'locked']);

    Native::test(Subscription::class)->assertSee('Compte verrouillé');
});

it('has no web billing link to manage the plan', function () {
    fakeBilling();

    expect(findNodeByRef(Native::test(Subscription::class)->tree(), 'subscription-manage'))->toBeNull();
});

it('is fully accessible', function () {
    fakeBilling();

    Native::test(Subscription::class)->assertAccessible();
});
