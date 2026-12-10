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

    'theme' => [

        // Mirrors the web app's Bento skin (lumexio resources/css/skin-bento.css): warm linen
        // and cream, near-black ink for actions, lime for what is selected or highlighted and
        // coral as the secondary accent. Status colours (success, warning) keep the web's base.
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

            'success' => '#059669',
            'on-success' => '#FFFFFF',

            // Design-system extras, used as `bg-theme-*` / `text-theme-*`.
            'ink-muted' => '#3D3B33',
            'line-strong' => '#C9C2B0',
            'card-line' => '#E2DCCD00',
            'primary-hover' => '#2C2C22',
            'primary-soft' => '#D4F25C',
            'primary-fg' => '#17170F',
            'primary-tint' => '#E2F294',
            'hero' => '#17170F',
            'hero-figure' => '#D4F25C',
            'chart' => '#6F8A14',
            'compare' => '#D8D2C2',
            'success-soft' => '#ECFDF5',
            'success-fg' => '#047857',
            'warning' => '#B8860B',
            'warning-soft' => '#FFFBEB',
            'warning-fg' => '#B45309',
            'danger-soft' => '#FDE4E1',
            'danger-fg' => '#B42318',
            'info' => '#FF6B4A',
            'info-soft' => '#FFE1D8',
            'info-fg' => '#A8321A',
            'violet' => '#7B5FD0',
            'violet-soft' => '#ECE7FA',
            'violet-fg' => '#5B43A8',
            'heat-1' => '#F7FBE3',
            'heat-2' => '#EEF7C4',
            'heat-3' => '#E2F294',
            'heat-4' => '#B7D63C',
            'heat-5' => '#6F8A14',
            'band' => '#FF6B4A1F',
            'tabbar' => '#FFFDF7DB',
            'scrim' => '#17170F80',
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
            'success' => '#059669',
            'on-success' => '#FFFFFF',

            'ink-muted' => '#D6D2C4',
            'line-strong' => '#45453A',
            'card-line' => '#2E2E2500',
            'primary-hover' => '#C3E33F',
            'primary-soft' => '#2B3312',
            'primary-fg' => '#D4F25C',
            'primary-tint' => '#45551A',
            'hero' => '#23231B',
            'hero-figure' => '#D4F25C',
            'chart' => '#D4F25C',
            'compare' => '#45453A',
            'success-soft' => '#0F2A22',
            'success-fg' => '#6EE7B7',
            'warning' => '#BB8C18',
            'warning-soft' => '#2D2210',
            'warning-fg' => '#FCD34D',
            'danger-soft' => '#3A1513',
            'danger-fg' => '#FDA29B',
            'info' => '#FF7A5C',
            'info-soft' => '#3D1A10',
            'info-fg' => '#FF9B82',
            'violet' => '#8A70DC',
            'violet-soft' => '#211A38',
            'violet-fg' => '#C4B5FD',
            'heat-1' => '#1B200B',
            'heat-2' => '#2F3A12',
            'heat-3' => '#45551A',
            'heat-4' => '#86A21F',
            'heat-5' => '#D4F25C',
            'band' => '#FF7A5C2E',
            'tabbar' => '#1A1A14DB',
            'scrim' => '#00000099',
        ],

        // Corner radii (points / dp) for native-ui controls, as the Bento skin: controls 14,
        // cards and sheets 24.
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

    // One bundled file per weight (see resources/fonts) — reference a weight
    // with `font="semibold"` etc. rather than `font-semibold`, which a single
    // weight custom font can't honour. `default` is the app-wide typeface:
    // DM Sans for text, Bricolage Grotesque for headings (`serif`) and big figures (`display`).
    'fonts' => [
        'default' => 'DMSans-Regular',
        'medium' => 'DMSans-Medium',
        'semibold' => 'DMSans-SemiBold',
        'bold' => 'DMSans-Bold',
        'display' => 'BricolageGrotesque-Bold',
        'serif' => 'BricolageGrotesque-ExtraBold',
        'serif-italic' => 'BricolageGrotesque-Bold',
    ],

];
