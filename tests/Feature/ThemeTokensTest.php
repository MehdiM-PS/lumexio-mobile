<?php

it('sets the Lumexio design-system colors as the light theme', function () {
    $light = config('native-ui.theme.light');

    expect($light['primary'])->toBe('#2D5D5A')
        ->and($light['on-primary'])->toBe('#FFFFFF')
        ->and($light['background'])->toBe('#FAFAF8')
        ->and($light['surface'])->toBe('#FFFFFF')
        ->and($light['surface-variant'])->toBe('#F5F4F0')
        ->and($light['on-surface'])->toBe('#0D0F12')
        ->and($light['on-surface-variant'])->toBe('#6B7280')
        ->and($light['outline'])->toBe('#E5E3DE')
        ->and($light['destructive'])->toBe('#DC2626')
        ->and($light['success'])->toBe('#059669')
        ->and($light['primary-soft'])->toBe('#EEF6F5')
        ->and($light['card-line'])->toBe('#B3E5E3DE'); // wire format: AARRGGBB, from authored CSS #E5E3DEB3
});

it('writes an explicit dark palette instead of auto-deriving one', function () {
    $dark = config('native-ui.theme.dark');

    expect($dark['background'])->toBe('#0E1012')
        ->and($dark['surface'])->toBe('#16191C')
        ->and($dark['primary'])->toBe('#3A7F79')
        ->and($dark['primary-fg'])->toBe('#8FCDC6')
        ->and($dark['on-surface'])->toBe('#ECEEF0');
});

it('defaults to Plus Jakarta Sans with one alias per bundled weight', function () {
    expect(config('native-ui.fonts'))->toMatchArray([
        'default' => 'PlusJakartaSans-Regular',
        'semibold' => 'PlusJakartaSans-SemiBold',
        'bold' => 'PlusJakartaSans-Bold',
        'serif' => 'InstrumentSerif-Regular',
    ]);

    foreach (config('native-ui.fonts') as $file) {
        expect(resource_path("fonts/{$file}.ttf"))->toBeFile();
    }
});
