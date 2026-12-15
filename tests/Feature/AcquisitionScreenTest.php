<?php

use App\NativeComponents\Screens\Acquisition;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

function fakeAcquisitionEndpoints(array $consentMissing = []): void
{
    $channels = [
        ['channel' => 'organic_search', 'label' => 'Recherche organique', 'orders' => 196, 'revenue' => 14820.0, 'revenue_share' => 61.0, 'avg_order_value' => 75.6, 'new_customer_share' => 31.0, 'margin' => 5180.0],
        ['channel' => 'meta_ads', 'label' => 'Meta Ads', 'orders' => 84, 'revenue' => 6180.0, 'revenue_share' => 25.0, 'avg_order_value' => 73.6, 'new_customer_share' => 46.0, 'margin' => 1350.0],
        ['channel' => null, 'label' => 'Non suivi', 'orders' => 40, 'revenue' => 3400.0, 'revenue_share' => 14.0, 'avg_order_value' => 85.0, 'new_customer_share' => 0.0, 'margin' => 900.0],
    ];

    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/acquisition*channel=meta_ads*' => Http::response(['channels' => $channels, 'coverage' => [], 'trend' => [], 'breakdown' => [
            ['key' => 'Retargeting 30 j', 'orders' => 52, 'revenue' => 3900.0, 'avg_order_value' => 75.0],
        ]], 200),
        '*/acquisition*' => Http::response([
            'coverage' => ['tracked_orders' => 280, 'total_orders' => 320, 'rate' => 87.5],
            'channels' => $channels,
            'trend' => ['labels' => ['12/10', '13/10', '19/10'], 'datasets' => [
                ['channel' => 'organic_search', 'label' => 'Recherche organique', 'data' => [100.0, 50.0, 80.0]],
                ['channel' => 'meta_ads', 'label' => 'Meta Ads', 'data' => [20.0, 10.0, 40.0]],
            ]],
            'consent_signal_missing' => $consentMissing,
            'breakdown' => null,
        ], 200),
    ]);
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
});

it('shows coverage, the weekly stack and the channel list', function () {
    fakeAcquisitionEndpoints();

    $screen = Native::visit('/sales/acquisition')
        ->assertTabActive('Ventes')
        ->assertSee('88 % des commandes suivies')
        ->assertSee('Recherche organique')
        ->assertSee('14 820 €')
        ->assertSee('61,0 % · 196 cmd')
        ->assertSee('Non suivi');

    expect(array_column($screen->instance()->weeks(), 'label'))->toBe(['S42', 'S43']);
});

it('opens a channel with its KPIs, campaigns and the Meta UTM note', function () {
    fakeAcquisitionEndpoints();

    $screen = Native::test(Acquisition::class);
    $screen->press('acquisition-channel-meta_ads');

    $screen->assertSee('Campagnes')
        ->assertSee('Retargeting 30 j')
        ->assertSee('52 commandes · panier 75 €')
        ->assertSee('utm_source=facebook');

    expect(findNodeByRef($screen->tree(), 'acquisition-detail-sheet')['props']['title'] ?? null)->toBe('Meta Ads');

    $screen->dismissSheet('closeChannel');
    expect($screen->get('openChannel'))->toBeNull();
});

it('warns when a shop sends no consent signal', function () {
    fakeAcquisitionEndpoints([['shop_id' => 'shop-1', 'shop_name' => 'Maison Arlo']]);

    Native::test(Acquisition::class)->assertSee('Aucune source d\'acquisition reçue de Maison Arlo');
});

it('is fully accessible', function () {
    fakeAcquisitionEndpoints();

    Native::test(Acquisition::class)->assertAccessible();
});
