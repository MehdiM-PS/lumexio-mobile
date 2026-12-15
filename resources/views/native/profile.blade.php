@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Settings → Apple Account: avatar and name centred, then inset groups
    // with the label leading and the field filling the row.
    $group = 'w-full rounded-[22] bg-theme-surface';
    $caption = 'px-4 pt-5 pb-[6] text-[13] text-theme-on-surface-variant';
    $footnote = 'px-4 pt-[6] text-[13] leading-[18px] text-theme-on-surface-variant';
    $row = 'w-full items-center gap-3 px-4 py-[12]';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $label = 'w-[92] text-[16] text-theme-on-surface';
    $field = 'flex-1 text-[16] text-theme-on-surface';
@endphp
{{-- Pushed from the account sheet into a fresh native_root_stack, hence
the explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="Compte" back />

<scroll-view fill>
    <column class="w-full px-4 pt-2 pb-10">
        @if ($lastApiError)
            <row ref="profile-error" class="w-full mb-3 items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full items-center gap-2 pt-2 pb-3">
            <column class="h-[84] w-[84] items-center justify-center rounded-full bg-[#D4F25C]">
                <text ref="profile-initials" font="display" class="text-[32] text-[#17170F]">{{ $this->accountInitials() }}</text>
            </column>
            <text font="display" class="text-[24] tracking-tight text-theme-on-background">{{ trim($firstNameInput.' '.$lastNameInput) ?: 'Mon compte' }}</text>
            <text class="text-[15] text-theme-on-surface-variant">{{ $emailInput }}</text>
        </column>

        @if (filled($pendingEmail))
            <row ref="profile-pending-email" class="w-full mt-2 items-start gap-3 rounded-[22] bg-theme-warning-soft p-4">
                <native:icon :ios="Ios::EnvelopeBadge" :android="AndroidOutlined::Mail" :size="18" class="text-theme-warning-fg" />
                <column class="flex-1 gap-1">
                    <text class="text-[15] leading-[20px] text-theme-warning-fg">Changement en attente de confirmation : {{ $pendingEmail }}</text>
                    <pressable ref="profile-cancel-pending" class="self-start py-1" @press="cancelPendingEmail">
                        @if ($cancellingEmail)
                            <activity-indicator size="small" />
                        @else
                            <text font="semibold" class="text-[15] text-theme-warning-fg">Annuler le changement</text>
                        @endif
                    </pressable>
                </column>
            </row>
        @endif

        <text class="{{ $caption }}">Informations du profil</text>
        <column ref="profile-info" class="{{ $group }}">
            <row class="{{ $row }}">
                <text class="{{ $label }}">Prénom</text>
                <native:bare-text-input ref="profile-first-name-input" native:model="firstNameInput" a11y-label="Prénom" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="{{ $label }}">Nom</text>
                <native:bare-text-input ref="profile-last-name-input" native:model="lastNameInput" a11y-label="Nom" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="{{ $label }}">Email</text>
                <native:bare-text-input ref="profile-email-input" native:model="emailInput" keyboard="email" a11y-label="Email" class="{{ $field }}" />
            </row>
        </column>

        <column class="{{ $group }} mt-5">
            <row class="{{ $row }}">
                <text class="{{ $label }}">Mot de passe</text>
                <native:bare-text-input ref="profile-current-password-input" native:model="currentPasswordInput" secure placeholder="Actuel" a11y-label="Mot de passe actuel" class="{{ $field }}" />
            </row>
        </column>
        <text class="{{ $footnote }}">Requis uniquement si vous changez d'adresse email. Un lien de vérification sera envoyé à la nouvelle adresse.</text>

        <column class="w-full mt-5">
            @if ($saved)
                <row ref="profile-saved" class="w-full h-[50] items-center justify-center gap-2 rounded-full bg-theme-success-soft">
                    <native:icon :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="18" class="text-theme-success-fg" />
                    <text font="semibold" class="text-[16] text-theme-success-fg">Enregistré</text>
                </row>
            @else
                <pressable ref="profile-save-button" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="save">
                    @if ($saving)
                        <activity-indicator size="small" :color="theme('on-primary')" />
                    @else
                        <text font="semibold" class="text-[16] text-theme-on-primary">Enregistrer</text>
                    @endif
                </pressable>
            @endif
        </column>

        <column class="{{ $group }} mt-6">
            <pressable ref="profile-security" class="w-full" @press="goSecurity" a11y-label="Mot de passe et sécurité">
                <row class="{{ $row }}">
                    <column class="h-[30] w-[30] items-center justify-center rounded-[8] bg-[#17170F]">
                        <native:icon :ios="Ios::LockFill" :android="AndroidOutlined::Lock" :size="15" class="text-[#D4F25C]" />
                    </column>
                    <text class="flex-1 text-[16] text-theme-on-surface">Mot de passe et sécurité</text>
                    <native:icon :ios="Ios::ChevronRight" :android="AndroidOutlined::ChevronRight" :size="13" class="text-theme-line-strong" />
                </row>
            </pressable>
        </column>
    </column>
</scroll-view>
