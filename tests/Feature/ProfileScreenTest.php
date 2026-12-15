<?php

use App\NativeComponents\Screens\Profile;
use App\NativeComponents\Screens\Security;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

function fakeProfileEndpoints(array $user = ['first_name' => 'Marie', 'last_name' => 'Chevalier', 'name' => 'Marie Chevalier', 'email' => 'marie@boutique-principale.fr']): void
{
    Http::fake([
        '*/api/v1/auth/me' => Http::response(['user' => $user]),
        '*/api/v1/auth/profile/pending-email' => Http::response(['user' => array_merge($user, ['pending_email' => null])]),
        '*/api/v1/auth/profile' => Http::response(['user' => array_merge($user, ['last_name' => 'Dupont', 'name' => 'Marie Dupont'])]),
    ]);
}

it('loads the current user into the form on mount', function () {
    fakeProfileEndpoints();

    $screen = Native::test(Profile::class);

    expect($screen->get('firstNameInput'))->toBe('Marie')
        ->and($screen->get('lastNameInput'))->toBe('Chevalier')
        ->and($screen->get('emailInput'))->toBe('marie@boutique-principale.fr');
});

it('saves the profile and reflects the server response', function () {
    fakeProfileEndpoints();

    $screen = Native::test(Profile::class);
    $screen->set('lastNameInput', 'Dupont')->call('save');

    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && $request['first_name'] === 'Marie' && $request['last_name'] === 'Dupont' && ! isset($request['name']));
    expect($screen->get('lastNameInput'))->toBe('Dupont');
    expect($screen->get('lastApiError'))->toBeNull();
    expect(findNodeByRef($screen->tree(), 'profile-saved'))->not->toBeNull();
});

it('shows a pending email change and cancels it', function () {
    fakeProfileEndpoints(['name' => 'Marie Chevalier', 'email' => 'marie@boutique-principale.fr', 'pending_email' => 'marie@nouvelle.fr']);

    $screen = Native::test(Profile::class);
    $screen->assertSee('Changement en attente de confirmation : marie@nouvelle.fr');

    $screen->press('profile-cancel-pending');

    Http::assertSent(fn ($request) => $request->method() === 'DELETE' && str_ends_with((string) $request->url(), '/auth/profile/pending-email'));
    expect($screen->get('pendingEmail'))->toBeNull();
});

it('has no appearance picker: the app follows the system appearance', function () {
    fakeProfileEndpoints();

    $screen = Native::test(Profile::class);

    expect(findNodeByRef($screen->tree(), 'profile-appearance'))->toBeNull();
    $screen->assertDontSee('Apparence');
});

it('opens Sécurité from the password row', function () {
    fakeProfileEndpoints();

    Native::test(Profile::class)->press('profile-security')->assertNavigatedTo('/profile/security');
});

it('surfaces a validation error from the server without clearing the form', function () {
    // Deliberately doesn't call fakeProfileEndpoints() first — Http::fake()'s
    // stub matching is first-registered-wins (PendingRequest::buildStubHandler()
    // takes ->filter()->first() over all accumulated stubCallbacks), so an
    // earlier '*/api/v1/auth/profile' success stub would shadow this test's
    // 422 stub for the same URL rather than being overridden by it.
    Http::fake([
        '*/api/v1/auth/me' => Http::response(['user' => ['name' => 'Marie Chevalier', 'email' => 'marie@boutique-principale.fr']]),
        '*/api/v1/auth/profile' => Http::response(['message' => 'validation error', 'errors' => ['email' => ['Cette adresse est déjà utilisée.']]], 422),
    ]);

    $screen = Native::test(Profile::class);
    $screen->set('emailInput', 'taken@example.com')->call('save');

    expect($screen->get('lastApiError'))->not->toBeNull();
    expect($screen->get('emailInput'))->toBe('taken@example.com');
});

it('changes the password and clears the form on success', function () {
    fakeProfileEndpoints();
    Http::fake(['*/api/v1/auth/password' => Http::response(['message' => 'Mot de passe mis à jour'])]);

    $screen = Native::test(Security::class);
    $screen->set('currentPasswordInput', 'old-pass')
        ->set('newPasswordInput', 'new-pass-123')
        ->set('newPasswordConfirmationInput', 'new-pass-123')
        ->call('changePassword');

    expect($screen->get('lastApiError'))->toBeNull();
    expect($screen->get('currentPasswordInput'))->toBe('');
    expect($screen->get('newPasswordInput'))->toBe('');
    expect($screen->get('newPasswordConfirmationInput'))->toBe('');
});

it('surfaces a password-change server error and keeps the form filled', function () {
    Http::fake([
        '*/api/v1/auth/me' => Http::response(['user' => ['name' => 'Marie Chevalier', 'email' => 'marie@boutique-principale.fr']]),
        '*/api/v1/auth/password' => Http::response([
            'message' => 'validation error',
            'errors' => ['current_password' => ['Le mot de passe actuel est incorrect.']],
        ], 422),
    ]);

    $screen = Native::test(Security::class);
    $screen->set('currentPasswordInput', 'wrong')
        ->set('newPasswordInput', 'new-pass-123')
        ->set('newPasswordConfirmationInput', 'new-pass-123')
        ->call('changePassword');

    expect($screen->get('lastApiError'))->not->toBeNull();
    expect($screen->get('currentPasswordInput'))->toBe('wrong');
});

it('splits a legacy single name field into first and last name', function () {
    fakeProfileEndpoints(['name' => 'Jean de La Fontaine', 'email' => 'jean@example.com']);

    $screen = Native::test(Profile::class);

    expect($screen->get('firstNameInput'))->toBe('Jean')
        ->and($screen->get('lastNameInput'))->toBe('de La Fontaine')
        ->and(findNodeByRef($screen->tree(), 'profile-initials')['props']['text'] ?? null)->toBe('JD');
});

it('ignores a second password change while the first one is still being sent', function () {
    Http::fake();

    Native::test(Security::class)
        ->set('currentPasswordInput', 'old-pass')
        ->set('newPasswordInput', 'new-pass-123')
        ->set('newPasswordConfirmationInput', 'new-pass-123')
        ->set('savingPassword', true)
        ->call('changePassword');

    Http::assertNothingSent();
});
