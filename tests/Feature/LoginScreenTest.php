<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\Login;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Facades\Browser;
use Native\Mobile\Testing\Native;

it('renders the login form', function () {
    Native::test(Login::class)
        ->assertSee('Lumexio')
        ->assertElement('bare_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'email-input')
        ->assertElement('bare_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'password-input')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'submit-button' && ($node['on_press'] ?? null) === callbackIdFor('submit'));
});

it('logs in and navigates to shop selection on success', function () {
    Http::fake(['*/auth/login' => Http::response([
        'user' => ['id' => 1, 'name' => 'Mehdi', 'email' => 'mehdi@lumexio.test', 'is_subscribed' => true],
        'token' => '1|abc123',
    ], 200)]);

    Native::test(Login::class)
        ->set('email', 'mehdi@lumexio.test')
        ->set('password', 'secret')
        ->call('submit')
        ->assertReplacedWith('/shops/select');

    expect(LocalState::current()->fresh()->token)->toBe('1|abc123');
});

it('shows the API error message on invalid credentials', function () {
    Http::fake(['*/auth/login' => Http::response([
        'message' => 'The given data was invalid.',
        'errors' => ['email' => ['Ces identifiants ne correspondent pas.']],
    ], 422)]);

    Native::test(Login::class)
        ->set('email', 'mehdi@lumexio.test')
        ->set('password', 'wrong')
        ->call('submit')
        ->assertNoNavigation()
        ->assertSee('Ces identifiants ne correspondent pas.');
});

it('is fully accessible', function () {
    Native::test(Login::class)->assertAccessible();
});

it('renders the logo image, headline, and trust badges', function () {
    $screen = Native::test(Login::class);

    // Not collectText(): it's protected on TestableComponent, unreachable
    // from a Pest test. assertSee() already does a str_contains() search
    // over the same collected text internally, so it covers both cases.
    expect(findNodeByRef($screen->tree(), 'login-logo'))->not->toBeNull();
    $screen
        ->assertSee('Anticipez-les.')
        ->assertSee('Hébergé en France');
});

it('never sends the user to the web app to sign up', function () {
    Browser::shouldReceive('open', 'inApp')->never();

    $screen = Native::test(Login::class);

    expect(method_exists($screen->instance(), 'openSignup'))->toBeFalse();
    $screen->assertDontSee('Essai gratuit');
});

it('asks for the two-factor code when the account has it on, then signs in with it', function () {
    Http::fake(['*/auth/login' => Http::sequence()
        ->push([
            'message' => 'Un code de vérification en deux étapes est requis.',
            'errors' => ['code' => ['Un code de vérification en deux étapes est requis.']],
            'two_factor_required' => true,
        ], 422)
        ->push(['user' => ['id' => 1, 'email' => 'mehdi@lumexio.test'], 'token' => '1|2fa'], 200),
    ]);

    $screen = Native::test(Login::class)
        ->set('email', 'mehdi@lumexio.test')
        ->set('password', 'secret')
        ->call('submit')
        ->assertNoNavigation()
        ->assertElement('bare_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'two-factor-code-input');

    expect($screen->get('lastApiError'))->toBeNull();

    $screen->set('twoFactorCode', '123456')
        ->call('submit')
        ->assertReplacedWith('/shops/select');

    Http::assertSent(fn ($request) => ($request['code'] ?? null) === '123456' && ! isset($request['recovery_code']) && $request['email'] === 'mehdi@lumexio.test');
    expect(LocalState::current()->fresh()->token)->toBe('1|2fa');
});

it('sends a recovery code instead when the merchant switches to it', function () {
    Http::fake(['*/auth/login' => Http::sequence()
        ->push(['message' => 'Code requis.', 'errors' => ['code' => ['Code requis.']], 'two_factor_required' => true], 422)
        ->push(['user' => ['id' => 1], 'token' => '1|rec'], 200),
    ]);

    Native::test(Login::class)
        ->set('email', 'mehdi@lumexio.test')
        ->set('password', 'secret')
        ->call('submit')
        ->call('toggleRecoveryCode')
        ->set('twoFactorCode', 'abcd-efgh')
        ->call('submit')
        ->assertReplacedWith('/shops/select');

    Http::assertSent(fn ($request) => ($request['recovery_code'] ?? null) === 'abcd-efgh' && ! isset($request['code']));
});

it('shows the API error when the two-factor code is wrong', function () {
    Http::fake(['*/auth/login' => Http::sequence()
        ->push(['message' => 'Code requis.', 'errors' => ['code' => ['Code requis.']], 'two_factor_required' => true], 422)
        ->push(['message' => 'Ce code est invalide ou a expiré.', 'errors' => ['code' => ['Ce code est invalide ou a expiré.']]], 422),
    ]);

    Native::test(Login::class)
        ->set('email', 'mehdi@lumexio.test')
        ->set('password', 'secret')
        ->call('submit')
        ->set('twoFactorCode', '000000')
        ->call('submit')
        ->assertNoNavigation()
        ->assertSee('Ce code est invalide ou a expiré.');
});
