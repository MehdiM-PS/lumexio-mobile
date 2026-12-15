@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $row = 'w-full items-center gap-3 px-4 py-[12]';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $field = 'flex-1 text-[16] text-theme-on-surface';
@endphp
{{-- Pushed into a fresh native_root_stack, hence the explicit `back`
(see supplier-form.blade.php). --}}
<top-bar title="Sécurité" back />

<scroll-view fill>
    <column class="w-full px-4 pt-2 pb-10">
        @if ($lastApiError)
            <row ref="security-error" class="w-full mb-3 items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <text class="px-4 pt-3 pb-[6] text-[13] text-theme-on-surface-variant">Changer le mot de passe</text>
        <column class="w-full rounded-[22] bg-theme-surface">
            <row class="{{ $row }}">
                <native:bare-text-input ref="profile-current-password-input" native:model="currentPasswordInput" secure placeholder="Mot de passe actuel" a11y-label="Mot de passe actuel" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <native:bare-text-input ref="profile-new-password-input" native:model="newPasswordInput" secure placeholder="Nouveau mot de passe" a11y-label="Nouveau mot de passe" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <native:bare-text-input ref="profile-new-password-confirmation-input" native:model="newPasswordConfirmationInput" secure placeholder="Confirmer le nouveau mot de passe" a11y-label="Confirmer le nouveau mot de passe" class="{{ $field }}" />
            </row>
        </column>

        <pressable ref="profile-change-password-button" class="w-full h-[50] mt-5 items-center justify-center rounded-full bg-theme-primary" @press="changePassword">
            @if ($savingPassword)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-[16] text-theme-on-primary">Mettre à jour le mot de passe</text>
            @endif
        </pressable>
    </column>
</scroll-view>
