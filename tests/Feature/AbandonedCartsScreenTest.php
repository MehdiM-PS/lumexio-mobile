<?php

use App\NativeComponents\Screens\AbandonedCarts;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

function fakeCartsEndpoints(array $carts): void
{
    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/abandoned-carts*' => Http::response(['abandoned_carts' => $carts, 'pagination' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 100, 'total' => count($carts)]], 200),
    ]);
}

function cart(string $date, float $total, bool $converted): array
{
    return ['id' => crc32($date.$total), 'total' => $total, 'has_been_converted' => $converted, 'cart_created_at' => Carbon::parse($date)->toIso8601String()];
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-19 10:00:00'));
});

it('summarises the period\'s carts: abandonment rate, lost revenue, recovery', function () {
    fakeCartsEndpoints([
        cart('2026-10-18', 100, false),
        cart('2026-10-12', 60, true),
        cart('2026-10-05', 80, false),
        cart('2026-10-01', 40, true),
        cart('2026-08-01', 999, false), // outside 30 days
    ]);

    Native::visit('/sales/carts')
        ->assertTabActive('Ventes')
        ->assertSee('50 %')
        ->assertSee('Élevé')
        ->assertSee('180 €') // lost
        ->assertSee('90,00 €') // average abandoned
        ->assertSee('+18 €') // 10 % recovery
        ->assertSee('Actions recommandées');
});

it('buckets carts per ISO week for the evolution chart', function () {
    fakeCartsEndpoints([
        cart('2026-10-18', 100, false),
        cart('2026-10-12', 60, true),
        cart('2026-10-13', 50, false),
    ]);

    $weeks = Native::test(AbandonedCarts::class)->instance()->weeks();

    expect(array_column($weeks, 'label'))->toBe(['S42'])
        ->and($weeks[0]['lost'])->toBe(150.0);
});

it('flags a high abandonment rate', function () {
    fakeCartsEndpoints([cart('2026-10-18', 100, false), cart('2026-10-17', 100, false)]);

    expect(findNodeByRef(Native::test(AbandonedCarts::class)->tree(), 'carts-high-rate'))->not->toBeNull();
});

it('updates the recovery estimate with the selected rate', function () {
    fakeCartsEndpoints([cart('2026-10-18', 200, false)]);

    Native::test(AbandonedCarts::class)
        ->press('carts-recovery-2')
        ->assertSee('+40 €');
});

it('is fully accessible', function () {
    fakeCartsEndpoints([cart('2026-10-18', 100, false)]);

    Native::test(AbandonedCarts::class)->assertAccessible();
});
