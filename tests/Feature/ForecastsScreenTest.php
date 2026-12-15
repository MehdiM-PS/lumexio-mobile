<?php

use App\NativeComponents\Screens\Forecasts;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
});

function fakeForecastsEndpoint(?array $summary = null, ?string $error = null, array $daily = []): void
{
    $historical = collect(range(29, 0))->map(fn (int $ago) => ['date' => today()->subDays($ago)->toDateString(), 'revenue' => 1500.0 + $ago])->all();
    $forecasts = collect(range(1, 30))->map(fn (int $ahead) => [
        'forecast_date' => today()->addDays($ahead)->toDateString(), 'predicted_revenue' => 1700.0, 'predicted_quantity' => 20, 'confidence_score' => 80,
    ])->all();

    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/orders/stats*' => Http::response(['stats' => ['daily_breakdown' => $daily]], 200),
        '*/products*' => Http::response(['products' => [['id' => 7, 'name' => 'Diffuseur Cèdre']]], 200),
        '*/forecasts*' => $error !== null
            ? Http::response(['message' => $error], 500)
            : Http::response([
                'historical' => $historical,
                'forecasts' => $forecasts,
                'summary' => $summary ?? ['forecast_7d' => 11900.0, 'forecast_30d' => 52900.0, 'historical_7d' => 10840.0, 'historical_30d' => 48230.0, 'trend' => 'up', 'confidence' => 87],
                'top_product_forecasts' => [['product_id' => 42, 'name' => 'Bougie Figuier 220 g', 'total_quantity' => 142.0, 'total_revenue' => 4260.0]],
                'upcoming_events' => [['id' => 1, 'name' => 'Black Friday', 'type' => 'commercial', 'type_label' => 'Commercial', 'start_date' => '2026-11-27', 'end_date' => '2026-11-27']],
            ], 200),
    ]);
}

it('shows the forecast KPIs, trend, confidence, events and per-product forecasts', function () {
    fakeForecastsEndpoint();

    Native::visit('/forecasts')
        ->assertTabActive('Prévisions')
        ->assertSee('Prévision 7 j')
        ->assertSee('11 900 €')
        ->assertSee('vs 48 230 € (30 j passés)')
        ->assertSee('En hausse')
        ->assertSee('87 %')
        ->assertSee('Black Friday')
        ->assertSee('dans 39 jours')
        ->assertSee('Bougie Figuier 220 g')
        ->assertSee('142 u.')
        ->assertSee('4 260 €')
        ->assertDontSee('Fiabilité faible');
});

it('joins the real and forecast curves on today, with a confidence band and a today marker', function () {
    fakeForecastsEndpoint();

    $screen = Native::test(Forecasts::class);
    $config = chartConfig(findNodeByRef($screen->tree(), 'forecast-chart'));

    expect($config['labels'])->toHaveCount(60)
        ->and($config['marker'])->toBe(29)
        ->and($config['focus'])->toBe(29)
        ->and($config['series'][0]['data'][29])->toEqual(1500)
        ->and($config['series'][0]['data'][30])->toBeNull()
        ->and($config['series'][1]['data'][29])->toEqual(1500)
        ->and($config['series'][1]['dashed'])->toBeTrue()
        ->and($config['series'][1]['low'][30])->toEqual(1360) // 1700 − 20 %
        ->and($config['series'][1]['high'][30])->toEqual(2040);
});

it('warns when the confidence is low', function () {
    fakeForecastsEndpoint(['forecast_7d' => 0, 'forecast_30d' => 0, 'historical_7d' => 0, 'historical_30d' => 0, 'trend' => 'down', 'confidence' => 48]);

    Native::test(Forecasts::class)->assertSee('Fiabilité faible')->assertSee('En baisse');
});

it('builds the weekday × month seasonality grid from daily order stats', function () {
    fakeForecastsEndpoint(daily: [
        ['date' => '2026-10-17', 'count' => 10, 'total' => 1000.0], // a Saturday in October
        ['date' => '2026-10-13', 'count' => 1, 'total' => 50.0], // a Tuesday
    ]);

    $heatmap = Native::test(Forecasts::class)->instance()->heatmap();

    expect($heatmap['rows'])->toHaveCount(7)
        ->and($heatmap['rows'][5]['day'])->toBe('Sam')
        ->and($heatmap['rows'][5]['cells'][9])->toBe(5) // Saturday × October is the peak
        ->and($heatmap['rows'][1]['cells'][9])->toBe(1);
});

it('switches the seasonality metric', function () {
    fakeForecastsEndpoint();

    $screen = Native::test(Forecasts::class);
    $screen->changeTab('forecast-heatmap-metric', 2);

    expect($screen->get('heatmapMetric'))->toBe(2);
    $screen->assertSee('valeurs en commandes par jour');
});

it('loads the per-product forecast for a searched product', function () {
    fakeForecastsEndpoint();

    $screen = Native::test(Forecasts::class);
    expect($screen->get('selectedProductId'))->toBe(42);

    $screen->set('productSearch', 'Cèdre');
    $screen->press('forecast-product-7');

    expect($screen->get('selectedProductId'))->toBe(7);
    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/forecasts') && ($request['product_id'] ?? null) == 7);
});

it('shows a generic error instead of crashing on failure', function () {
    fakeForecastsEndpoint(error: 'boom');

    Native::test(Forecasts::class)
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'forecast-error');
});

it('is wrapped in a refreshable that calls refresh on pull-to-refresh', function () {
    fakeForecastsEndpoint();

    Native::test(Forecasts::class)
        ->assertElement('refreshable', fn (array $n): bool => ($n['props']['on_refresh'] ?? null) === callbackIdFor('refresh'));
});

it('is fully accessible', function () {
    fakeForecastsEndpoint();

    Native::test(Forecasts::class)->assertAccessible();
});
