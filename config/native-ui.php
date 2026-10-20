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

        // Mirrors the web app's design system (lumexio-web-app
        // resources/css/theme.css) — the same tokens the mobile mockups use.
        'light' => [
            'primary' => '#2D5D5A',
            'on-primary' => '#FFFFFF',

            'secondary' => '#6B7280',
            'on-secondary' => '#FFFFFF',

            'surface' => '#FFFFFF',
            'on-surface' => '#0D0F12',
            'background' => '#FAFAF8',
            'on-background' => '#0D0F12',

            'surface-variant' => '#F5F4F0',
            'on-surface-variant' => '#6B7280',

            'outline' => '#E5E3DE',

            'destructive' => '#DC2626',
            'on-destructive' => '#FFFFFF',

            'accent' => '#D97706',
            'on-accent' => '#FFFFFF',

            'success' => '#059669',
            'on-success' => '#FFFFFF',

            // Design-system extras, used as `bg-theme-*` / `text-theme-*`.
            'ink-muted' => '#3D4147',
            'line-strong' => '#CAC7C1',
            'card-line' => '#E5E3DEB3',
            'primary-hover' => '#264E4C',
            'primary-soft' => '#EEF6F5',
            'primary-fg' => '#264E4C',
            'primary-tint' => '#D5E9E7',
            'hero' => '#2D5D5A',
            'chart' => '#2D5D5A',
            'compare' => '#9CA3AF',
            'success-soft' => '#ECFDF5',
            'success-fg' => '#047857',
            'warning' => '#D97706',
            'warning-soft' => '#FFFBEB',
            'warning-fg' => '#B45309',
            'danger-soft' => '#FEF2F2',
            'danger-fg' => '#B91C1C',
            'info' => '#2563EB',
            'info-soft' => '#EFF6FF',
            'info-fg' => '#1D4ED8',
            'violet' => '#8B5CF6',
            'violet-soft' => '#F3EFFE',
            'violet-fg' => '#6D28D9',
            'heat-1' => '#EEF6F5',
            'heat-2' => '#D5E9E7',
            'heat-3' => '#AED3CF',
            'heat-4' => '#4F938D',
            'heat-5' => '#2D5D5A',
            'band' => '#D977061F',
            'tabbar' => '#FFFFFFDB',
            'scrim' => '#0D0F1280',
        ],

        'dark' => [
            'primary' => '#3A7F79',
            'on-primary' => '#FFFFFF',
            'secondary' => '#979EA7',
            'on-secondary' => '#FFFFFF',
            'surface' => '#16191C',
            'on-surface' => '#ECEEF0',
            'background' => '#0E1012',
            'on-background' => '#ECEEF0',
            'surface-variant' => '#1C2024',
            'on-surface-variant' => '#979EA7',
            'outline' => '#2A2F34',
            'destructive' => '#DC2626',
            'on-destructive' => '#FFFFFF',
            'accent' => '#D97706',
            'on-accent' => '#FFFFFF',
            'success' => '#059669',
            'on-success' => '#FFFFFF',

            'ink-muted' => '#C3C8CE',
            'line-strong' => '#3B4147',
            'card-line' => '#2A2F34',
            'primary-hover' => '#458D87',
            'primary-soft' => '#16302E',
            'primary-fg' => '#8FCDC6',
            'primary-tint' => '#1F4341',
            'hero' => '#1F4341',
            'chart' => '#4F938D',
            'compare' => '#6B7280',
            'success-soft' => '#0F2A22',
            'success-fg' => '#6EE7B7',
            'warning' => '#D97706',
            'warning-soft' => '#2D2210',
            'warning-fg' => '#FCD34D',
            'danger-soft' => '#2E1616',
            'danger-fg' => '#FCA5A5',
            'info' => '#2563EB',
            'info-soft' => '#111F38',
            'info-fg' => '#93C5FD',
            'violet' => '#8B5CF6',
            'violet-soft' => '#211A38',
            'violet-fg' => '#C4B5FD',
            'heat-1' => '#122524',
            'heat-2' => '#16302E',
            'heat-3' => '#1F4341',
            'heat-4' => '#2C5D59',
            'heat-5' => '#4F938D',
            'band' => '#D977062E',
            'tabbar' => '#16191CDB',
            'scrim' => '#00000099',
        ],

        // Corner radii (points / dp) for native-ui controls: badges 6,
        // buttons/inputs 12, cards/sheets 16 — per the mockups.
        'radius-sm' => 6,
        'radius-md' => 12,
        'radius-lg' => 16,
        'radius-full' => 9999,

        // Font size scale (points / sp).
        'font-sm' => 14,
        'font-md' => 16,
        'font-lg' => 20,
        'font-xl' => 24,
    ],

    // One bundled file per weight (see resources/fonts) — reference a weight
    // with `font="semibold"` etc. rather than `font-semibold`, which a single
    // weight custom font can't honour. `default` is the app-wide typeface.
    'fonts' => [
        'default' => 'PlusJakartaSans-Regular',
        'medium' => 'PlusJakartaSans-Medium',
        'semibold' => 'PlusJakartaSans-SemiBold',
        'bold' => 'PlusJakartaSans-Bold',
        'serif' => 'InstrumentSerif-Regular',
        'serif-italic' => 'InstrumentSerif-Italic',
    ],

];
