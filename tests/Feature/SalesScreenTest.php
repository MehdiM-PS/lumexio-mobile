<?php

use App\NativeComponents\Screens\Sales;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

function fakeSalesEndpoints(array $overrides = [], ?string $error = null): void
{
    if ($error !== null) {
        Http::fake([
            '*/auth/me' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.com']]),
            '*/revenue*' => Http::response(['message' => $error], 500),
            '*/segments/stats*' => Http::response(['segments' => []], 200),
        ]);

        return;
    }

    $defaults = [
        'metrics' => [
            'current' => ['revenue' => 89400.0, 'orders' => 612, 'avg_order' => 146.0, 'new_customers' => 89],
            'previous' => ['revenue' => 79800.0, 'orders' => 567, 'avg_order' => 141.0, 'new_customers' => 77],
            'changes' => ['revenue' => 12.0, 'orders' => 8.0, 'avg_order' => 3.0, 'new_customers' => 15.0],
        ],
        'top_products' => [
            ['product_id' => 1, 'name' => 'Sneakers Runner Pro', 'sales' => 214, 'revenue' => 14200.0],
            ['product_id' => 2, 'name' => 'Jean Slim Bleu', 'sales' => 168, 'revenue' => 9800.0],
        ],
        'charts' => [
            'revenue_margin' => ['labels' => ['S1', 'S2', 'S3'], 'revenue' => [100.0, 200.0, 300.0], 'margin' => [10.0, 20.0, 30.0]],
            'avg_cart' => ['labels' => ['S1', 'S2', 'S3'], 'avgCart' => [50.0, 60.0, 70.0], 'groupBy' => 'daily'],
            'category_breakdown' => [
                ['label' => 'Chaussures', 'amount' => 34200.0, 'pct' => 38],
                ['label' => 'Vêtements', 'amount' => 27900.0, 'pct' => 31],
            ],
            'category' => [
                'labels' => ['05/10', '06/10', '13/10'],
                'datasets' => [
                    ['label' => 'Chaussures', 'data' => [100.0, 50.0, 80.0]],
                    ['label' => 'Vêtements', 'data' => [40.0, 10.0, 60.0]],
                ],
            ],
        ],
    ];

    Http::fake([
        '*/auth/me' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.com']]),
        '*/revenue*' => Http::response(array_replace_recursive($defaults, $overrides), 200),
        '*/segments/stats*' => Http::response(['total_customers' => 300, 'segments' => [
            ['name' => 'vip', 'customers_count' => 214],
            ['name' => 'loyal', 'customers_count' => 86],
        ]], 200),
    ]);
}

it('shows the Ventes title and its section chips, CA & ventes active', function () {
    fakeSalesEndpoints();

    $screen = Native::visit('/sales')
        ->assertTabActive('Ventes')
        ->assertNavTitle('Ventes')
        ->assertSee('CA & ventes')
        ->assertSee('Paniers abandonnés')
        ->assertSee('Acquisition');

    expect(findNodeByRef($screen->tree(), 'sales-section-orders'))->not->toBeNull();
});

it('defaults to the last 30 days, sent as a custom range', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
    fakeSalesEndpoints();

    $screen = Native::test(Sales::class);

    expect($screen->get('salesPeriod'))->toBe('days30');
    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/revenue')
        && ($request['period'] ?? null) === 'custom'
        && ($request['start_date'] ?? null) === '2026-09-20'
        && ($request['end_date'] ?? null) === '2026-10-19');
    $screen->assertSee('20 sept. – 19 oct. 2026');
});

it('sends the API period for the calendar segments', function (int $index, string $period) {
    fakeSalesEndpoints();

    $screen = Native::test(Sales::class);
    $screen->call('setSalesPeriod', $index);

    Http::assertSent(fn ($request) => str_contains((string) $request->url(), '/revenue')
        && ($request['period'] ?? null) === $period);
})->with([[2, 'month'], [3, 'year']]);

it('picks the period from the native segmented control, whose change Jump sends as an index', function () {
    fakeSalesEndpoints();

    $screen = Native::test(Sales::class);
    $screen->assertElement('button_group', fn (array $n): bool => ($n['ref'] ?? null) === 'sales-period'
        && ($n['props']['options'] ?? null) === ['7 j', '30 j', 'Ce mois', 'Année']);

    $screen->fireEvent('sales-period', 13, ['index' => 2]);

    expect($screen->get('salesPeriod'))->toBe('month');
});

it('shows the 4 KPI tiles with their signed deltas', function () {
    fakeSalesEndpoints();

    Native::test(Sales::class)
        ->assertSee('Chiffre d’affaires')
        ->assertSee('89 400 €')
        ->assertSee('+12,0 %')
        ->assertSee('vs 30 j préc.')
        ->assertSee('Nouveaux clients');
});

it('hides the comparison table until Comparer is switched on', function () {
    fakeSalesEndpoints();

    $screen = Native::test(Sales::class);
    expect(findNodeByRef($screen->tree(), 'sales-comparison'))->toBeNull();

    $screen->toggle('sales-compare-toggle', true);

    expect(findNodeByRef($screen->tree(), 'sales-comparison'))->not->toBeNull();
    $screen->assertSee('Comparaison : 30 j vs 30 j préc.')->assertSee('79 800 €');
});

it('hands the CA/marge chart both series with the curve-only style', function () {
    fakeSalesEndpoints();

    $config = chartConfig(findNodeByRef(Native::test(Sales::class)->tree(), 'sales-revenue-chart'));

    expect($config['type'])->toBe('line')
        ->and($config['axis'])->toBeFalse()
        ->and(array_column($config['series'], 'name'))->toBe(['CA', 'Marge nette']);
});

it('stacks category revenue per ISO week', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
    fakeSalesEndpoints();

    $weeks = Native::test(Sales::class)->instance()->categoryWeeks();

    // 05/10 and 06/10 fall in S41 (200 €), 13/10 in S42 (140 €).
    expect(array_column($weeks, 'label'))->toBe(['S41', 'S42'])
        ->and($weeks[0]['height'])->toBe(120)
        ->and($weeks[1]['height'])->toBe(84);
});

it('ranks top products with a meter relative to the best seller', function () {
    fakeSalesEndpoints();

    $rows = Native::test(Sales::class)->instance()->topProductRows();

    expect($rows[0]['percent'])->toBe(100)
        ->and($rows[1]['percent'])->toBe(69)
        ->and($rows[0]['sold'])->toBe('214 vendus');
});

it('shows segment counts from /segments/stats', function () {
    fakeSalesEndpoints();

    Native::test(Sales::class)->assertSee('Segmentation clients')->assertSee('214')->assertSee('Fidèles');
});

it('shows a generic error instead of crashing on failure', function () {
    fakeSalesEndpoints(error: 'boom');

    Native::test(Sales::class)
        ->assertElement('row', fn (array $n): bool => ($n['ref'] ?? null) === 'sales-error');
});

it('opens the shop switcher sheet from the shared header trait', function () {
    fakeSalesEndpoints();
    Http::fake(['*/api/v1/shops' => Http::response(['shops' => []])]);

    $screen = Native::test(Sales::class);
    $screen->call('openShopSwitcher');

    expect($screen->get('shopSheetOpen'))->toBeTrue();
});

it('is fully accessible', function () {
    fakeSalesEndpoints();

    Native::test(Sales::class)->assertAccessible();
});
