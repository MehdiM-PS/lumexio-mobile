<?php

use App\Exceptions\Api\ServerErrorApiException;
use App\Exceptions\Api\ValidationApiException;
use App\Services\LumexioApiTask;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

/** What the background lane hands back to the screen: the result after its JSON hop. */
function acrossTheLane(array $encoded): array
{
    return json_decode(json_encode($encoded), true);
}

it('carries a validation error and its field messages back from the background lane', function () {
    Http::fake(['*/api/v1/auth/password' => Http::response([
        'message' => 'Le mot de passe actuel est incorrect.',
        'errors' => ['current_password' => ['Le mot de passe actuel est incorrect.']],
    ], 422)]);

    $encoded = (new LumexioApiTask)->handle('patch', ['/auth/password', ['current_password' => 'wrong']]);
    $error = LumexioApiTask::decode(acrossTheLane($encoded)['result']);

    expect($error)->toBeInstanceOf(ValidationApiException::class)
        ->and($error->errors)->toBe(['current_password' => ['Le mot de passe actuel est incorrect.']]);
});

it('turns an unexpected failure into the generic server error and reports it', function () {
    Exceptions::fake();

    $error = LumexioApiTask::decode(acrossTheLane(LumexioApiTask::encode(new RuntimeException('disk full'))));

    expect($error)->toBeInstanceOf(ServerErrorApiException::class)
        ->and($error->getMessage())->toBe('Une erreur est survenue. Réessaie plus tard.');
    Exceptions::assertReported(RuntimeException::class);
});
