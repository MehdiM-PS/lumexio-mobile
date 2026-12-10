@php
    $label = 'text-sm text-theme-ink-muted';
    $field = 'w-full py-[14] px-[14] rounded-xl border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
@endphp
{{-- Pushed into a fresh native_root_stack, hence the explicit `back`
(see supplier-form.blade.php). --}}
<top-bar title="Sécurité" back />

<scroll-view fill>
    <column class="w-full px-5 pt-3 pb-10 gap-4">
        @if ($lastApiError)
            <row ref="security-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-4">
            <text font="semibold" class="text-base text-theme-on-surface">Changer le mot de passe</text>
            <column class="w-full mt-[14] gap-[14]">
                <column class="w-full gap-[6]">
                    <text font="medium" class="{{ $label }}">Mot de passe actuel</text>
                    <native:bare-text-input ref="profile-current-password-input" native:model="currentPasswordInput" secure a11y-label="Mot de passe actuel" class="{{ $field }}" />
                </column>
                <column class="w-full gap-[6]">
                    <text font="medium" class="{{ $label }}">Nouveau mot de passe</text>
                    <native:bare-text-input ref="profile-new-password-input" native:model="newPasswordInput" secure a11y-label="Nouveau mot de passe" class="{{ $field }}" />
                </column>
                <column class="w-full gap-[6]">
                    <text font="medium" class="{{ $label }}">Confirmer le nouveau mot de passe</text>
                    <native:bare-text-input ref="profile-new-password-confirmation-input" native:model="newPasswordConfirmationInput" secure a11y-label="Confirmer le nouveau mot de passe" class="{{ $field }}" />
                </column>
                <pressable ref="profile-change-password-button" class="w-full h-[48] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="changePassword">
                    @if ($savingPassword)
                        <activity-indicator size="small" :color="theme('on-primary')" />
                    @else
                        <text font="semibold" class="text-[15] text-theme-on-primary">Mettre à jour le mot de passe</text>
                    @endif
                </pressable>
            </column>
        </column>
    </column>
</scroll-view>
