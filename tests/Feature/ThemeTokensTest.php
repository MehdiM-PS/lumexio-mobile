<?php

it('sets the web Bento skin colors as the light theme', function () {
    $light = config('native-ui.theme.light');

    expect($light['primary'])->toBe('#17170F')
        ->and($light['on-primary'])->toBe('#FFFDF7')
        ->and($light['background'])->toBe('#EFEBE1')
        ->and($light['surface'])->toBe('#FFFDF7')
        ->and($light['surface-variant'])->toBe('#F5F1E7')
        ->and($light['on-surface'])->toBe('#17170F')
        ->and($light['on-surface-variant'])->toBe('#6B685D')
        ->and($light['outline'])->toBe('#E2DCCD')
        ->and($light['destructive'])->toBe('#D92D20')
        ->and($light['accent'])->toBe('#FF6B4A')
        ->and($light['primary-soft'])->toBe('#D4F25C')
        ->and($light['hero'])->toBe('#17170F')
        ->and($light['hero-figure'])->toBe('#D4F25C')
        ->and($light['chart'])->toBe('#6F8A14')
        ->and($light['card-line'])->toBe('#00E2DCCD'); // flat cards; wire format AARRGGBB, from authored CSS #E2DCCD00
});

it('writes the Bento dark palette instead of auto-deriving one', function () {
    $dark = config('native-ui.theme.dark');

    expect($dark['background'])->toBe('#0F0F0B')
        ->and($dark['surface'])->toBe('#1A1A14')
        ->and($dark['primary'])->toBe('#D4F25C')
        ->and($dark['on-primary'])->toBe('#17170F')
        ->and($dark['primary-fg'])->toBe('#D4F25C')
        ->and($dark['on-surface'])->toBe('#F3F0E6');
});

it('uses the Bento radii', function () {
    expect(config('native-ui.theme.radius-md'))->toBe(14)
        ->and(config('native-ui.theme.radius-lg'))->toBe(24);
});

it('sets DM Sans for text and Bricolage Grotesque for headings and figures, one alias per bundled weight', function () {
    expect(config('native-ui.fonts'))->toMatchArray([
        'default' => 'DMSans-Regular',
        'medium' => 'DMSans-Medium',
        'semibold' => 'DMSans-SemiBold',
        'bold' => 'DMSans-Bold',
        'display' => 'BricolageGrotesque-Bold',
        'serif' => 'BricolageGrotesque-ExtraBold',
    ]);

    foreach (config('native-ui.fonts') as $file) {
        expect(resource_path("fonts/{$file}.ttf"))->toBeFile();
    }
});
