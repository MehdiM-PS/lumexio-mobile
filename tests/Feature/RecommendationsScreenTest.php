<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\Recommendations;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function actionRecommendation(array $overrides = []): array
{
    return array_merge([
        'id' => 1, 'type' => 'restock', 'type_label' => 'Réassort', 'priority' => 'high', 'priority_label' => 'Haute',
        'title' => 'Réassortir la Bougie Figuier 220 g', 'description' => 'Le stock sera épuisé le 23/10.',
        'data_fields' => [['label' => 'Prix actuel', 'value' => '39,90 €'], ['label' => 'Prix recommandé', 'value' => '35,90 €']],
        'actions' => ['Commander 240 unités', 'Activer l’alerte de retour en stock'],
        'freshness_label' => 'Nouveau', 'ref' => 'BF-220', 'is_actioned' => false, 'actioned_status' => null,
    ], $overrides);
}

function fakeRecommendationsScreenEndpoints(array $open = [], array $actioned = [], array $rejected = []): void
{
    Http::fake([
        '*/recommendations/actioned*' => Http::response(['recommendations' => $actioned], 200),
        '*/recommendations/rejected*' => Http::response(['recommendations' => $rejected], 200),
        '*/recommendations/*/done*' => Http::response(['message' => 'ok'], 200),
        '*/recommendations/*/reopen*' => Http::response(['message' => 'ok'], 200),
        '*/recommendations*' => Http::response(['recommendations' => $open, 'stats' => ['total' => count($open), 'high_priority' => 0]], 200),
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.com']], 200),
    ]);
}

it('shows a French chip label when the API sends the type slug as its label', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation(['type' => 'stock_revenue_risk', 'type_label' => 'Stock_revenue_risk'])]);

    Native::visit('/recommendations')
        ->assertSee('Réassort')
        ->assertDontSee('Stock_revenue_risk');
});

it('is the Actions tab, listing open recommendations with their details', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation(), actionRecommendation(['id' => 2, 'priority' => 'low', 'title' => 'Préparer une promo', 'freshness_label' => 'Il y a 2 jours', 'ref' => null, 'data_fields' => []])]);

    Native::visit('/recommendations')
        ->assertTabActive('Actions')
        ->assertSee('Recommandations')
        ->assertSee('Urgent')
        ->assertSee('Réassort')
        ->assertSee('Nouveau')
        ->assertSee('BF-220')
        ->assertSee('Prix recommandé')
        ->assertSee('Actions recommandées')
        ->assertSee('Commander 240 unités')
        ->assertSee('Préparer une promo');
});

it('keeps the Actions tab badge in step with the open recommendations', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation(), actionRecommendation(['id' => 2])]);

    Native::test(Recommendations::class);

    expect(LocalState::current()->fresh()->open_recommendation_count)->toBe(2);
});

it('shows only urgent recommendations from the Urgentes card', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation(), actionRecommendation(['id' => 2, 'priority' => 'low', 'title' => 'Préparer une promo'])]);

    $screen = Native::test(Recommendations::class);
    $screen->press('recommendations-urgent-only');

    $screen->assertDontSee('Préparer une promo')->assertSee('Réassortir la Bougie Figuier 220 g');
});

it('marks a recommendation done', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation()]);

    Native::test(Recommendations::class)->press('recommendation-1-done');

    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with((string) $request->url(), '/recommendations/1/done'));
});

it('lists done recommendations with their follow-up and reopens one', function () {
    fakeRecommendationsScreenEndpoints(actioned: [actionRecommendation(['id' => 5, 'title' => 'Relancer les paniers', 'actioned_status' => 'resolved'])]);

    $screen = Native::test(Recommendations::class);
    $screen->changeTab('recommendations-view', 1);
    $screen->assertSee('Résolue — le signal a disparu');

    $screen->press('recommendation-closed-5-undo');

    Http::assertSent(fn ($request) => str_ends_with((string) $request->url(), '/recommendations/5/reopen'));
});

it('opens the shop switcher sheet from the shared header trait', function () {
    fakeRecommendationsScreenEndpoints();
    Http::fake(['*/shops*' => Http::response(['shops' => []], 200)]);

    $screen = Native::test(Recommendations::class);
    $screen->call('openShopSwitcher');

    expect($screen->get('shopSheetOpen'))->toBeTrue();
});

it('is fully accessible', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation()]);

    Native::test(Recommendations::class)->assertAccessible();
});

it('shows the web follow-up badge for each done recommendation status', function (?string $status, string $label) {
    fakeRecommendationsScreenEndpoints(actioned: [actionRecommendation(['id' => 5, 'type' => 'price_opportunity', 'actioned_status' => $status])]);

    $screen = Native::test(Recommendations::class);
    $screen->changeTab('recommendations-view', 1);

    expect(findNodeByRef($screen->tree(), 'recommendation-closed-5-status')['props']['text'] ?? null)->toBe($label);
})->with([
    'resolved' => ['resolved', 'Résolue — le signal a disparu'],
    'monitoring' => ['monitoring', 'Encore détectée — à ajuster'],
    'observing' => ['observing', 'En observation — effet mesuré à 30 jours'],
    'effective' => ['effective', 'A fait vendre'],
    'no effect' => ['no_effect', 'Sans effet sur les ventes'],
    'price unchanged' => ['price_unchanged', 'Prix inchangé'],
    'unknown' => [null, 'Encore détectée — à ajuster'],
]);

it('shows the freshness label of an older recommendation', function () {
    fakeRecommendationsScreenEndpoints([actionRecommendation(['freshness_label' => 'Actif depuis 3j'])]);

    $screen = Native::test(Recommendations::class);

    expect(findNodeByRef($screen->tree(), 'recommendation-1-freshness')['props']['text'] ?? null)->toBe('Actif depuis 3j');
});

it('hides the recommendation actions from a read-only member', function () {
    LocalState::current()->update(['shop_permissions' => ['recommendations' => 'read']]);
    fakeRecommendationsScreenEndpoints([actionRecommendation()], actioned: [actionRecommendation(['id' => 5, 'actioned_status' => 'resolved'])]);

    $screen = Native::test(Recommendations::class);

    expect(findNodeByRef($screen->tree(), 'recommendation-1-done'))->toBeNull()
        ->and(findNodeByRef($screen->tree(), 'recommendation-1-reject'))->toBeNull();

    $screen->changeTab('recommendations-view', 1);

    expect(findNodeByRef($screen->tree(), 'recommendation-closed-5-undo'))->toBeNull()
        ->and(findNodeByRef($screen->tree(), 'recommendation-closed-5-status'))->not->toBeNull();
});
