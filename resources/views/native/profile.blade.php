@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-4';
    $label = 'text-sm text-theme-ink-muted';
    $field = 'w-full py-[14] px-[14] rounded-xl border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
@endphp
{{-- Pushed from the account sheet into a fresh native_root_stack, hence
the explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="Compte" back />

<scroll-view fill>
    <column class="w-full px-5 pt-3 pb-10 gap-4">
        @if ($lastApiError)
            <row ref="profile-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <row class="w-full items-center gap-[14]">
            <column class="relative h-[66] w-[66]">
                <column class="absolute left-0 top-0 h-[64] w-[64] items-center justify-center rounded-full bg-theme-primary-tint">
                    <text ref="profile-initials" font="display" class="text-2xl text-theme-primary-fg">{{ $this->accountInitials() }}</text>
                </column>
                <column class="absolute right-0 bottom-0 h-[22] w-[22] items-center justify-center rounded-full bg-theme-primary border-theme-background border-[3]">
                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="10" class="text-theme-on-primary" />
                </column>
            </column>
            <column class="flex-1">
                <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Compte</text>
                <text class="mt-[2] text-[13] text-theme-ink-muted">Profil et sécurité</text>
            </column>
        </row>

        <column ref="profile-info" class="{{ $card }}">
            <text font="semibold" class="text-base text-theme-on-surface">Informations du profil</text>
            @if (filled($pendingEmail))
                <row ref="profile-pending-email" class="w-full mt-3 items-start gap-[10] rounded-xl bg-theme-warning-soft px-3 py-[10]">
                    <native:icon :ios="Ios::Envelope" :android="AndroidOutlined::Mail" :size="16" class="mt-[1] text-theme-warning-fg" />
                    <column class="flex-1">
                        <text class="text-[13] leading-[18px] text-theme-warning-fg">Changement en attente de confirmation : {{ $pendingEmail }}</text>
                        <pressable ref="profile-cancel-pending" class="mt-1 self-start py-1" @press="cancelPendingEmail">
                            <text font="bold" class="text-[13] underline text-theme-warning-fg">Annuler le changement</text>
                        </pressable>
                    </column>
                </row>
            @endif
            <column class="w-full mt-[14] gap-[14]">
                <row class="w-full gap-[10]">
                    <column class="flex-1 gap-[6]">
                        <text font="medium" class="{{ $label }}">Prénom</text>
                        <native:bare-text-input ref="profile-first-name-input" native:model="firstNameInput" a11y-label="Prénom" class="{{ $field }}" />
                    </column>
                    <column class="flex-1 gap-[6]">
                        <text font="medium" class="{{ $label }}">Nom</text>
                        <native:bare-text-input ref="profile-last-name-input" native:model="lastNameInput" a11y-label="Nom" class="{{ $field }}" />
                    </column>
                </row>
                <column class="w-full gap-[6]">
                    <text font="medium" class="{{ $label }}">Email</text>
                    <native:bare-text-input ref="profile-email-input" native:model="emailInput" keyboard="email" a11y-label="Email" class="{{ $field }}" />
                </column>
                <column class="w-full gap-[6]">
                    <text font="medium" class="{{ $label }}">Mot de passe actuel</text>
                    <native:bare-text-input ref="profile-current-password-input" native:model="currentPasswordInput" secure placeholder="••••••••" a11y-label="Mot de passe actuel" class="{{ $field }}" />
                    <text class="text-xs leading-[16px] text-theme-on-surface-variant">Requis uniquement si vous changez d'adresse email. Un lien de vérification sera envoyé à la nouvelle adresse.</text>
                </column>
                @if ($saved)
                    <row ref="profile-saved" class="w-full h-[48] items-center justify-center gap-2 rounded-xl bg-theme-success-soft">
                        <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="18" class="text-theme-success-fg" />
                        <text font="semibold" class="text-[15] text-theme-success-fg">Enregistré !</text>
                    </row>
                @else
                    <pressable ref="profile-save-button" class="w-full h-[48] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="save">
                        @if ($saving)
                            <activity-indicator size="small" :color="theme('on-primary')" />
                        @else
                            <text font="semibold" class="text-[15] text-theme-on-primary">Enregistrer</text>
                        @endif
                    </pressable>
                @endif
            </column>
        </column>

        <pressable ref="profile-security" class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm px-4 py-[14]" @press="goSecurity">
            <row class="w-full items-center gap-3">
                <column class="h-[34] w-[34] items-center justify-center rounded-[10] bg-theme-surface-variant">
                    <native:icon :ios="Ios::LockCircle" :android="AndroidOutlined::Lock" :size="18" class="text-theme-ink-muted" />
                </column>
                <column class="flex-1 gap-0">
                    <text font="semibold" class="text-[15] text-theme-on-surface">Mot de passe</text>
                    <text class="text-xs text-theme-on-surface-variant">Le changement se trouve dans Sécurité</text>
                </column>
                <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="16" class="text-theme-on-surface-variant" />
            </row>
        </pressable>

    </column>
</scroll-view>
