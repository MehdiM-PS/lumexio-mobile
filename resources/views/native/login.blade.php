<column fill center class="safe-area bg-theme-background px-6 gap-4">
    <text class="text-4xl text-center text-theme-on-background" font="heading">
        Lumexio
    </text>

    <outlined-text-input
        ref="email-input"
        native:model="email"
        label="Email"
        keyboard="email"
        :disabled="$loading"
    />

    <outlined-text-input
        ref="password-input"
        native:model="password"
        label="Mot de passe"
        secure
        keyboard="password"
        :disabled="$loading"
    />

    @if ($twoFactorRequired)
        <text ref="two-factor-hint" class="text-sm text-theme-on-surface-variant">
            {{ $useRecoveryCode ? 'Saisissez un de vos codes de récupération.' : "Saisissez le code à 6 chiffres de votre application d'authentification." }}
        </text>

        <outlined-text-input
            ref="two-factor-code-input"
            native:model="twoFactorCode"
            label="{{ $useRecoveryCode ? 'Code de récupération' : 'Code de vérification' }}"
            keyboard="{{ $useRecoveryCode ? 'text' : 'number' }}"
            :disabled="$loading"
        />

        <button ref="two-factor-toggle" variant="ghost" size="sm" @press="toggleRecoveryCode">
            {{ $useRecoveryCode ? "Utiliser le code de l'application" : 'Utiliser un code de récupération' }}
        </button>
    @endif

    @if ($lastApiError)
        <text ref="login-error" class="text-sm text-theme-destructive">{{ $lastApiError }}</text>
    @endif

    <button ref="submit-button" variant="primary" :loading="$loading" @press="submit">
        Se connecter
    </button>
</column>
