<?php

use App\Models\LocalState;
use App\NativeComponents\Screens\GoalForm;
use App\NativeComponents\Screens\Goals;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;

afterEach(function () {
    Carbon::setTestNow();
});

function sampleGoal(array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 1, 'name' => 'CA mensuel', 'metric' => 'revenue', 'visibility' => 'shared', 'kind' => 'recurring', 'period' => 'month',
        'starts_on' => null, 'ends_on' => null, 'target' => 60000, 'auto_seasonal' => true, 'can_edit' => true, 'overrides' => [],
        'current_period' => ['period_start' => '2026-10-01', 'period_end' => '2026-10-31', 'target' => 60000, 'is_upcoming' => false,
            'actual' => 40820, 'projected' => 61400, 'expected_to_date' => 38700, 'percent' => 68, 'status' => 'on_track'],
    ], $overrides);
}

function fakeGoalsEndpoints(array $goals): void
{
    Http::fake([
        '*/auth/me*' => Http::response(['user' => ['name' => 'Test User', 'email' => 'test@example.test']], 200),
        '*/goals/1/periods*' => Http::response(['periods' => [
            ['period_start' => '2026-09-01', 'period_end' => '2026-09-30', 'target' => 50000, 'actual' => 52100, 'status' => 'reached'],
            ['period_start' => '2026-08-01', 'period_end' => '2026-08-31', 'target' => 45000, 'actual' => 43900, 'status' => 'missed'],
        ]], 200),
        '*/goals/1/archive*' => Http::response(null, 204),
        '*/goals/1*' => Http::response(['goal' => sampleGoal()], 200),
        '*/goal-suggestions*' => Http::response(['suggestion' => ['period_start' => '2026-10-01', 'realistic' => 720, 'ambitious' => 800, 'explanation' => '657 commandes sur 30 jours.']], 200),
        '*/goals*' => Http::response(['goals' => $goals], 200),
    ]);
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00'));
    LocalState::current()->update(['shop_id' => 'shop-1']);
});

it('shows the current goals with their status, value and hints', function () {
    fakeGoalsEndpoints([sampleGoal()]);

    Native::visit('/sales/goals')
        ->assertTabActive('Ventes')
        ->assertSee('En cours 1')
        ->assertSee('CA mensuel')
        ->assertSee('En bonne voie')
        ->assertSee('40 820 €')
        ->assertSee('sur 60 000 €')
        ->assertSee('Attendu au 20/10 : 38 700 €')
        ->assertSee('Projection fin de période : 61 400 € (102 %)');
});

it('creates a goal from the + in the nav bar', function () {
    fakeGoalsEndpoints([sampleGoal()]);

    $screen = Native::test(Goals::class)->assertNavAction('add');
    expect(navBarActionNode($screen->tree(), 'add')['on_press'] ?? null)->toBe(callbackIdFor('newGoal'));
});

it('animates the progress bars and rolls the goal value', function () {
    fakeGoalsEndpoints([sampleGoal()]);

    Native::visit('/sales/goals')
        ->assertElement('column', fn (array $n): bool => ($n['props']['animate-duration'] ?? null) == 450 && ($n['props']['translate-x'] ?? 0) > 0)
        ->assertElement('text', fn (array $n): bool => ($n['props']['text'] ?? null) === '40 820 €' && ($n['props']['content_transition'] ?? $n['props']['content-transition'] ?? null) === 'numeric');
});

it('sorts upcoming goals into their own view', function () {
    fakeGoalsEndpoints([sampleGoal(['id' => 2, 'name' => 'Black Friday', 'current_period' => ['is_upcoming' => true, 'period_start' => '2026-11-24']])]);

    $screen = Native::test(Goals::class);
    $screen->assertSee('À venir 1');
    $screen->changeTab('goals-view', 1);

    $screen->assertSee('Black Friday')->assertSee('Commence le 24/11');
});

it('suggests goals for untracked metrics and creates one in a tap', function () {
    fakeGoalsEndpoints([sampleGoal()]);

    $screen = Native::test(Goals::class);
    $screen->assertSee('Objectifs suggérés')->assertSee('Commandes mensuel ≥ 720');

    $screen->press('goals-suggestion-orders');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && str_ends_with((string) $request->url(), '/shops/shop-1/goals')
        && $request['metric'] === 'orders'
        && $request['target'] == 720);
});

it('opens the history sheet and archives the goal', function () {
    fakeGoalsEndpoints([sampleGoal()]);

    $screen = Native::test(Goals::class);
    $screen->press('goal-1');
    expect(findNodeByRef($screen->tree(), 'goal-history-sheet')['props']['title'] ?? null)->toBe('CA mensuel');
    $screen->assertSee('Atteint')->assertSee('Manqué');

    $screen->press('goal-archive');

    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with((string) $request->url(), '/goals/1/archive'));
    expect($screen->get('openGoalId'))->toBeNull();
});

it('pre-fills the realistic suggestion in the goal form and creates the goal', function () {
    fakeGoalsEndpoints([]);

    $screen = Native::test(GoalForm::class);
    $screen->press('goal-form-metric-orders');

    expect($screen->get('target'))->toBe('720');
    expect(findNodeByRef($screen->tree(), 'goal-form-suggested'))->not->toBeNull();

    $screen->press('goal-form-submit');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request['metric'] === 'orders'
        && $request['suggestion_level'] === 'realistic'
        && $request['auto_seasonal'] === true);
    $screen->assertWentBack();
});

it('sends dates instead of a period for a one-off goal', function () {
    fakeGoalsEndpoints([]);

    $screen = Native::test(GoalForm::class);
    $screen->changeTab('goal-form-kind', 1);
    $screen->set('target', '180');
    $screen->press('goal-form-submit');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request['kind'] === 'one_off'
        && filled($request['starts_on'])
        && ! isset($request['period']));
});

it('takes the period and visibility from the goal form segmented controls, sent as indexes', function () {
    fakeGoalsEndpoints([]);

    $screen = Native::test(GoalForm::class);
    $screen->fireEvent('goal-form-period', 13, ['index' => 1]);
    $screen->fireEvent('goal-form-visibility', 13, ['index' => 1]);
    $screen->set('target', '150000');
    $screen->press('goal-form-submit');

    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request['period'] === 'quarter'
        && $request['visibility'] === 'personal');
});

it('loads an existing goal for editing and patches it', function () {
    fakeGoalsEndpoints([]);

    $screen = Native::visit('/sales/goals/1/edit');
    expect($screen->get('name'))->toBe('CA mensuel');

    $screen->press('goal-form-submit');

    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && str_ends_with((string) $request->url(), '/goals/1'));
});

it('is fully accessible', function () {
    fakeGoalsEndpoints([sampleGoal()]);

    Native::test(Goals::class)->assertAccessible();
    Native::test(GoalForm::class)->assertAccessible();
});

it('turns the structured suggestion explanation into a sentence', function () {
    Http::fake([
        '*/goal-suggestions*' => Http::response(['suggestion' => ['period_start' => '2026-10-01', 'realistic' => 720, 'ambitious' => 800, 'explanation' => [
            'recent_level' => 657.0, 'seasonal_effect_pct' => -4.2, 'track_record' => ['hits' => 9, 'tested' => 12], 'median_error_pct' => 6.35,
        ]]], 200),
        '*' => Http::response([], 200),
    ]);

    $screen = Native::visit('/sales/goals/create');

    expect($screen->get('suggestionExplanation'))
        ->toBe('niveau récent 657 € · effet saisonnier −4 % · atteint 9 fois sur 12 par le passé · écart médian 6,4 %.');
});
