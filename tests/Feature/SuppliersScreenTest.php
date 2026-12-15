<?php

use App\NativeComponents\Screens\Suppliers;
use Illuminate\Support\Facades\Http;
use Native\Mobile\AsyncTask;
use Native\Mobile\Testing\Native;

function fakeSuppliersScreenEndpoints(): void
{
    Http::fake([
        '*/api/v1/auth/me' => Http::response(['user' => ['name' => 'Marie Chevalier']]),
        '*/api/v1/suppliers?search=Textile*' => Http::response(['suppliers' => ['data' => [['id' => 2, 'name' => 'Textile SA']]]]),
        '*/api/v1/suppliers*' => Http::response(['suppliers' => ['data' => [['id' => 1, 'name' => 'Atelier Nord'], ['id' => 2, 'name' => 'Textile SA']]]]),
    ]);
}

it('runs a new search on the background lane and shows only its results', function () {
    fakeSuppliersScreenEndpoints();
    $screen = Native::test(Suppliers::class);
    $dispatchedOnMount = AsyncTask::fakeInstance()->count();

    $screen->set('search', 'Textile');

    expect(AsyncTask::fakeInstance()->count())->toBe($dispatchedOnMount + 1);
    $screen->assertSee('Textile SA')
        ->assertDontSee('Atelier Nord')
        ->assertSet('loading', false);
});

it('answers a search already in the cache without going to the background lane', function () {
    fakeSuppliersScreenEndpoints();
    $screen = Native::test(Suppliers::class)->set('search', 'Textile');
    $dispatched = AsyncTask::fakeInstance()->count();

    $screen->set('search', '')->set('search', 'Textile');

    expect(AsyncTask::fakeInstance()->count())->toBe($dispatched);
    $screen->assertSee('Textile SA')->assertDontSee('Atelier Nord');
});
