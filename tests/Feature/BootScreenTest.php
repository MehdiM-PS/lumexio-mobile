<?php

use App\Models\LocalState;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

it('goes straight to login when no token is stored', function () {
    Native::visit('/')->assertReplacedWith('/login');
});

it('goes to login and forgets the token when it was encrypted under another key', function () {
    LocalState::current();
    LocalState::query()->whereKey(1)->update([
        'token' => (new Encrypter(random_bytes(32), 'AES-256-CBC'))->encrypt('stale-token'),
        'active_shop_name' => 'Boutique',
    ]);

    Native::visit('/')->assertReplacedWith('/login');

    expect(LocalState::current()->token)->toBeNull()
        ->and(LocalState::current()->active_shop_name)->toBeNull();
});

it('goes to login when the stored token is rejected by the API', function () {
    LocalState::current()->update(['token' => 'stale-token']);
    Http::fake(['*/auth/me' => Http::response(['message' => 'Unauthenticated.'], 401)]);

    Native::visit('/')->assertReplacedWith('/login');
});

it('goes to shop selection when authenticated but no shop is selected', function () {
    LocalState::current()->update(['token' => 'valid-token']);
    Http::fake(['*/auth/me' => Http::response([
        'user' => ['id' => 1, 'name' => 'Mehdi', 'email' => 'mehdi@lumexio.test', 'is_subscribed' => true],
    ], 200)]);

    Native::visit('/')->assertReplacedWith('/shops/select');
});

it('still goes to shop selection when a shop was already selected, to revalidate it', function () {
    LocalState::current()->update(['token' => 'valid-token', 'shop_id' => 'shop-1']);
    Http::fake(['*/auth/me*' => Http::response([
        'user' => ['id' => 1, 'name' => 'Mehdi', 'email' => 'mehdi@lumexio.test', 'is_subscribed' => true],
    ], 200)]);

    Native::visit('/')->assertReplacedWith('/shops/select');
});

it('shows a retry action instead of an infinite spinner when the API is unreachable at boot', function () {
    LocalState::current()->update(['token' => 'valid-token']);
    Http::fake(fn () => throw new ConnectionException('Could not connect'));

    $test = Native::visit('/')
        ->assertNoNavigation()
        ->assertSee('Connexion indisponible. Vérifie ta connexion et réessaie.');

    expect($test->get('lastApiError'))->not->toBeNull();
});

it('proceeds to shop selection when retry succeeds after a failed boot', function () {
    LocalState::current()->update(['token' => 'valid-token']);

    $calls = 0;
    Http::fake(function () use (&$calls) {
        $calls++;

        if ($calls === 1) {
            throw new ConnectionException('Could not connect');
        }

        return Http::response([
            'user' => ['id' => 1, 'name' => 'Mehdi', 'email' => 'mehdi@lumexio.test', 'is_subscribed' => true],
        ], 200);
    });

    $test = Native::visit('/')->assertNoNavigation();

    $test->call('retry')->assertReplacedWith('/shops/select');
});
