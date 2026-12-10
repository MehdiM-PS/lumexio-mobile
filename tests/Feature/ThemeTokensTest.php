<?php

it('sets the Bento palette as the light theme', function () {
    $light = config('native-ui.theme.light');

    expect($light['primary'])->toBe('#17170F')
        ->and($light['on-primary'])->toBe('#FFFDF7')
        ->and($light['secondary'])->toBe('#D4F25C')
        ->and($light['on-secondary'])->toBe('#17170F')
        ->and($light['background'])->toBe('#EFEBE1')
        ->and($light['surface'])->toBe('#FFFDF7')
        ->and($light['surface-variant'])->toBe('#F5F1E7')
        ->and($light['outline'])->toBe('#E2DCCD')
        ->and($light['destructive'])->toBe('#D92D20')
        ->and($light['accent'])->toBe('#FF6B4A');
});

it('uses the Bento dark palette with lime actions', function () {
    $dark = config('native-ui.theme.dark');

    expect($dark['primary'])->toBe('#D4F25C')
        ->and($dark['on-primary'])->toBe('#17170F')
        ->and($dark['background'])->toBe('#0F0F0B')
        ->and($dark['surface'])->toBe('#1A1A14')
        ->and($dark['on-surface'])->toBe('#F3F0E6');
});

it('rounds cards and controls like the Bento skin', function () {
    expect(config('native-ui.theme.radius-md'))->toBe(14)
        ->and(config('native-ui.theme.radius-lg'))->toBe(24);
});

it('sets DM Sans as the body font and Bricolage Grotesque for headings', function () {
    expect(config('native-ui.fonts.default'))->toBe('DMSans-Regular')
        ->and(config('native-ui.fonts.heading'))->toBe('BricolageGrotesque-ExtraBold')
        ->and(file_exists(resource_path('fonts/DMSans-Regular.ttf')))->toBeTrue()
        ->and(file_exists(resource_path('fonts/BricolageGrotesque-ExtraBold.ttf')))->toBeTrue();
});
