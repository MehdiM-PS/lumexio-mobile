@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Sign-in as on an Apple setup screen: the app mark and name centred, one
    // inset group holding both fields, the button under it.
    $row = 'w-full items-center px-4 py-[14]';
    $field = 'flex-1 text-[17] text-theme-on-surface';
@endphp
<column fill class="safe-area bg-theme-background px-5 pt-4 pb-6">
    <column class="w-full flex-1 justify-center">
        <column class="w-full items-center gap-3 pb-8">
            <column ref="login-logo" class="h-[72] w-[72] items-center justify-center rounded-[20] bg-[#17170F]">
                <native:icon :ios="Ios::BoltFill" :android="AndroidOutlined::Bolt" :size="36" class="text-[#D4F25C]" />
            </column>
            <text font="display" class="text-[30] tracking-tight text-theme-on-background">Lumexio</text>
            <text class="text-center text-[15] text-theme-on-surface-variant">Connectez-vous avec votre compte Lumexio.</text>
        </column>

        <column class="w-full rounded-[22] bg-theme-surface">
            <row class="{{ $row }}">
                <native:bare-text-input ref="email-input" native:model="email" keyboard="email" placeholder="Email" :disabled="$loading" a11y-label="Email" class="{{ $field }}" />
            </row>
            <column class="h-[1] ml-4 bg-theme-outline" />
            <row class="{{ $row }}">
                <native:bare-text-input ref="password-input" native:model="password" secure keyboard="password" placeholder="Mot de passe" :disabled="$loading" a11y-label="Mot de passe" class="{{ $field }}" />
            </row>
            @if ($twoFactorRequired)
                <column class="h-[1] ml-4 bg-theme-outline" />
                <row class="{{ $row }}">
                    <native:bare-text-input ref="two-factor-code-input" native:model="twoFactorCode" keyboard="{{ $useRecoveryCode ? 'text' : 'number' }}" placeholder="{{ $useRecoveryCode ? 'Code de récupération' : 'Code à 6 chiffres' }}" :disabled="$loading" a11y-label="{{ $useRecoveryCode ? 'Code de récupération' : 'Code de vérification' }}" class="{{ $field }}" />
                </row>
            @endif
        </column>

        @if ($twoFactorRequired)
            <text ref="two-factor-hint" class="px-4 pt-2 text-[13] leading-[18px] text-theme-on-surface-variant">
                {{ $useRecoveryCode ? 'Saisissez un de vos codes de récupération.' : "Saisissez le code à 6 chiffres de votre application d'authentification." }}
            </text>
            <pressable ref="two-factor-toggle" class="self-start px-4 py-[6]" @press="toggleRecoveryCode">
                <text font="semibold" class="text-[15] text-theme-primary-fg">{{ $useRecoveryCode ? "Utiliser le code de l'application" : 'Utiliser un code de récupération' }}</text>
            </pressable>
        @endif

        @if ($lastApiError)
            <row ref="login-error" class="w-full mt-3 items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::ErrorOutline" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <pressable ref="submit-button" class="w-full h-[52] mt-5 items-center justify-center rounded-full bg-theme-primary {{ $loading ? 'opacity-80' : '' }}" @press="submit" a11y-label="Se connecter">
            @if ($loading)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-[17] text-theme-on-primary">Se connecter</text>
            @endif
        </pressable>
    </column>

    <row class="w-full justify-center items-center gap-[6]">
        <native:icon :ios="Ios::LockFill" :android="AndroidOutlined::Lock" :size="12" class="text-theme-on-surface-variant" />
        <text class="text-[13] text-theme-on-surface-variant">Hébergé en France · IA européenne</text>
    </row>
</column>
