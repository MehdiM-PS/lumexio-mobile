<?php

/**
 * Native UI — Theme Tokens
 *
 * Published via `php artisan vendor:publish --tag=native-ui-config`.
 * Edit to customize your app's visual identity in one place.
 *
 * For dynamic per-tenant theming, use Nativephp\NativeUi\Theme::merge([...])
 * from a service provider. Runtime merges deep-merge on top of these values.
 *
 * Decision log: /docs/NATIVE-UI-REWRITE-PLAN.md (D — theme layer)
 */

return [

    /*
    |---------------------------------------------------------------------------
    | Theme
    |---------------------------------------------------------------------------
    |
    | 17 color tokens, 4 radii, 4 font sizes, font family.
    |
    | "on-X" means "color of content placed ON a surface of color X"
    |   — i.e., text/icons on that background.
    |
    | Color tokens accept:
    |   - CSS hex: '#B91C1C', '#F00', or with alpha '#8B5CF680' (#RRGGBBAA)
    |   - Tailwind palette names: 'red-300', 'orange-800'
    |   - Opacity modifiers on either: 'red-300/20', '#8B5CF6/50'
    |
    | Dark mode is auto-derived from `light` when `dark` is not set. To opt
    | into explicit dark tokens, fill out the `dark` block.
    |
    | The default pairs meet WCAG AA (4.5:1) — if you customize, keep each
    | `on-*` color at 4.5:1 contrast against its background token.
    |
    */

    /*
    | Bento skin of the web app (resources/css/skin-bento.css in the Lumexio web repo):
    | warm linen canvas and cream cards, near-black ink for actions, lime as the brand
    | colour (`secondary`) and coral as the accent that marks what needs attention.
    | Errors stay red. Dark mode follows the web skin's own dark palette.
    */
    'theme' => [

        'light' => [
            'primary' => '#17170F',
            'on-primary' => '#FFFDF7',

            'secondary' => '#D4F25C',
            'on-secondary' => '#17170F',

            'surface' => '#FFFDF7',
            'on-surface' => '#17170F',
            'background' => '#EFEBE1',
            'on-background' => '#17170F',

            'surface-variant' => '#F5F1E7',
            'on-surface-variant' => '#6B685D',

            'outline' => '#E2DCCD',

            'destructive' => '#D92D20',
            'on-destructive' => '#FFFFFF',

            'accent' => '#FF6B4A',
            'on-accent' => '#17170F',

            'success' => '#4F6610',
            'on-success' => '#FFFDF7',
        ],

        'dark' => [
            'primary' => '#D4F25C',
            'on-primary' => '#17170F',

            'secondary' => '#2B3312',
            'on-secondary' => '#D4F25C',

            'surface' => '#1A1A14',
            'on-surface' => '#F3F0E6',
            'background' => '#0F0F0B',
            'on-background' => '#F3F0E6',

            'surface-variant' => '#23231B',
            'on-surface-variant' => '#A29E90',

            'outline' => '#2E2E25',

            'destructive' => '#F04438',
            'on-destructive' => '#17170F',

            'accent' => '#FF7A5C',
            'on-accent' => '#17170F',

            'success' => '#B7D63C',
            'on-success' => '#17170F',
        ],

        // Corner radii (points / dp): Bento controls are 14, cards 24, buttons pills.
        'radius-sm' => 10,
        'radius-md' => 14,
        'radius-lg' => 24,
        'radius-full' => 9999,

        // Font size scale (points / sp).
        'font-sm' => 14,
        'font-md' => 16,
        'font-lg' => 20,
        'font-xl' => 24,
    ],

    /*
    | DM Sans for the body, Bricolage Grotesque for headings and large figures
    | (`font="heading"`), as on the web Bento skin.
    */
    'fonts' => [
        'default' => 'DMSans-Regular',
        'heading' => 'BricolageGrotesque-ExtraBold',
        'heading-bold' => 'BricolageGrotesque-Bold',
    ],

];
