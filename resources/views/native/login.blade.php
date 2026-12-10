@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $field = 'w-full py-4 px-4 rounded-xl border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
@endphp
<column fill class="safe-area bg-theme-background justify-between px-6 pt-4 pb-9">
    <column class="w-full">
        <row class="items-center gap-[10]">
            <column ref="login-logo" class="h-[36] w-[36] items-center justify-center rounded-[10] bg-theme-primary shadow-md">
                <native:icon :ios="Ios::Bolt" :android="AndroidOutlined::Bolt" :size="18" class="text-theme-on-primary" />
            </column>
            <text font="bold" class="text-xl tracking-tight text-theme-on-background">Lumexio</text>
        </row>

        <native:lumexio-chart
            ref="login-chart"
            type="line"
            :labels="array_fill(0, 7, '')"
            :series="[
                ['name' => 'Ventes', 'data' => [10, 14, 12, 26, 30, 44, null], 'color' => 'theme:primary-tint'],
                ['name' => 'Prévision', 'data' => [null, null, null, null, null, 44, 64], 'color' => '#FF6B4A', 'dashed' => true],
            ]"
            :axis="false"
            :grid="false"
            :zoom="false"
            :legend="false"
            a11y-label=""
            class="w-full h-[96] mt-4"
        />

        <column class="w-full mt-6">
            <text font="serif" class="text-[44] leading-[1.02] tracking-tight text-theme-on-background">Arrêtez de subir vos ventes.</text>
            <text font="serif-italic" class="text-[44] leading-[1.02] tracking-tight text-theme-primary">Anticipez-les.</text>
        </column>
        <text class="mt-[14] text-[15] leading-[22px] text-theme-ink-muted">Prévisions de ventes, alertes de rupture et scoring clients par IA, directement sur votre boutique PrestaShop ou Shopify.</text>
    </column>

    <column class="w-full gap-[14]">
        <column class="w-full gap-[6]">
            <text font="medium" class="text-sm text-theme-ink-muted">Email</text>
            <native:bare-text-input ref="email-input" native:model="email" keyboard="email" placeholder="vous@boutique.fr" :disabled="$loading" a11y-label="Email" class="{{ $field }}" />
        </column>
        <column class="w-full gap-[6]">
            <text font="medium" class="text-sm text-theme-ink-muted">Mot de passe</text>
            <native:bare-text-input ref="password-input" native:model="password" secure keyboard="password" placeholder="••••••••" :disabled="$loading" a11y-label="Mot de passe" class="{{ $field }}" />
        </column>

        @if ($twoFactorRequired)
            <column class="w-full gap-[6]">
                <text ref="two-factor-hint" font="medium" class="text-sm text-theme-ink-muted">
                    {{ $useRecoveryCode ? 'Saisissez un de vos codes de récupération.' : "Saisissez le code à 6 chiffres de votre application d'authentification." }}
                </text>
                <native:bare-text-input ref="two-factor-code-input" native:model="twoFactorCode" keyboard="{{ $useRecoveryCode ? 'text' : 'number' }}" placeholder="{{ $useRecoveryCode ? 'xxxxx-xxxxx' : '123456' }}" :disabled="$loading" a11y-label="{{ $useRecoveryCode ? 'Code de récupération' : 'Code de vérification' }}" class="{{ $field }}" />
                <pressable ref="two-factor-toggle" class="py-[6]" @press="toggleRecoveryCode">
                    <text font="semibold" class="text-[13] text-theme-primary-fg">{{ $useRecoveryCode ? "Utiliser le code de l'application" : 'Utiliser un code de récupération' }}</text>
                </pressable>
            </column>
        @endif

        @if ($lastApiError)
            <row ref="login-error" class="w-full items-center gap-2 rounded-[10] bg-theme-danger-soft px-3 py-[10]">
                <native:icon :ios="Ios::ExclamationmarkCircle" :android="AndroidOutlined::ErrorOutline" :size="16" class="text-theme-danger-fg" />
                <text font="medium" class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <pressable ref="submit-button" class="w-full h-[54] mt-1 items-center justify-center rounded-full bg-theme-primary shadow-md {{ $loading ? 'opacity-80' : '' }}" @press="submit" a11y-label="Se connecter">
            @if ($loading)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-base text-theme-on-primary">Se connecter</text>
            @endif
        </pressable>


        <row class="w-full justify-center items-center gap-[6]">
            <native:icon :ios="Ios::LockCircle" :android="AndroidOutlined::Lock" :size="14" class="text-theme-on-surface-variant" />
            <text class="text-xs text-theme-on-surface-variant">Hébergé en France · IA européenne</text>
        </row>
    </column>
</column>
