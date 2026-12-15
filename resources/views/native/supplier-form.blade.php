@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
{{--
    `back` (show-navigation-icon) IS required here, despite this screen only
    ever being reached via navigate() (i.e. always pushed). Source-verified
    (no on-device test — no simulator in this environment):

    - NativeRootStackRenderer.swift only draws a manual back chevron when
      `showBack && isRoot` — pushed levels (`isRoot == false`) get the
      chevron for free from SwiftUI's own NavigationStack, no prop needed.
    - BUT this screen is a top-level route with NO NativeLayout, so it
      publishes its own `native_root_stack` sentinel — a DIFFERENT
      NavigationStack from the tab it was pushed from (Suppliers, which
      renders via `native_root_tabs` + PerTabNavigationCoordinator).
    - NativeElementBridge.swift explicitly resets the singleton
      NavigationCoordinator (`isFreshStackMount` → `NavigationCoordinator
      .shared.reset()`) every time the root sentinel TYPE changes to
      `native_root_stack` from something else (tabs, WebView, nothing) —
      not just on the app's first-ever publish. Since this screen is
      always reached FROM the tabs chrome (Suppliers), every navigation here
      is a fresh stack mount: `rootUri` gets cleared, then
      NavigationCoordinator.swift's `receive()` seeds it from the very
      next uri it gets — SupplierForm's own. So this screen is `isRoot:
      true` on ITS stack on every visit, even though PHP's router
      considers it "pushed".
    - `isRoot: true` + `back` unset (defaults false) => NO chevron at all
      and no way back. Hence: explicit `back` here.
--}}
<top-bar title="{{ $supplierId === null ? 'Nouveau fournisseur' : 'Modifier le fournisseur' }}" back />

@php
    // An inset-grouped form, as a new contact in Contacts: label leading,
    // the field filling the rest of the row, footnotes under the groups.
    $group = 'w-full rounded-[22] bg-theme-surface';
    $row = 'w-full items-center gap-3 px-4 py-[12]';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $field = 'flex-1 text-[16] text-theme-on-surface';
    $footnote = 'px-4 pt-[6] text-[13] leading-[18px] text-theme-on-surface-variant';
@endphp
<scroll-view fill>
    <column class="w-full px-4 pt-2 pb-8">
        @if ($lastApiError)
            <row ref="supplier-form-error" class="w-full mb-3 items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="{{ $group }}">
            <row class="{{ $row }}">
                <text class="w-[96] text-[16] text-theme-on-surface">Nom</text>
                <native:bare-text-input ref="supplier-name" native:model="name" keyboard="text" placeholder="Nom du fournisseur" a11y-label="Nom" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="w-[96] text-[16] text-theme-on-surface">Contact</text>
                <native:bare-text-input ref="supplier-contact-name" native:model="contactName" keyboard="text" placeholder="Nom du contact" a11y-label="Contact" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="w-[96] text-[16] text-theme-on-surface">Email</text>
                <native:bare-text-input ref="supplier-email" native:model="email" keyboard="email" placeholder="contact@fournisseur.com" a11y-label="Email" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="w-[96] text-[16] text-theme-on-surface">Téléphone</text>
                <native:bare-text-input ref="supplier-phone" native:model="phone" keyboard="phone" placeholder="+33 1 23 45 67 89" a11y-label="Téléphone" class="{{ $field }}" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="w-[96] text-[16] text-theme-on-surface">Adresse</text>
                <native:bare-text-input ref="supplier-address" native:model="address" keyboard="text" placeholder="Adresse postale" a11y-label="Adresse" class="{{ $field }}" />
            </row>
        </column>

        <column class="{{ $group }} mt-6">
            <row class="{{ $row }}">
                <text class="flex-1 text-[16] text-theme-on-surface">Délai de livraison</text>
                <native:bare-text-input ref="supplier-lead-time" native:model="leadTimeDays" keyboard="number" placeholder="15" a11y-label="Délai de livraison en jours" class="w-[64] text-right text-[16] text-theme-on-surface" />
                <text class="text-[16] text-theme-on-surface-variant">jours</text>
            </row>
        </column>
        <text class="{{ $footnote }}">Vide : 15 jours par défaut. Les produits de ce fournisseur suivent ce délai.</text>

        <column class="{{ $group }} mt-6">
            <row class="{{ $row }} items-start">
                <native:bare-text-input ref="supplier-notes" native:model="notes" keyboard="text" multiline :min-lines="3" placeholder="Notes : conditions, délais, remarques…" a11y-label="Notes" class="{{ $field }}" />
            </row>
        </column>
    </column>
</scroll-view>

<native:bottom-bar class="glass">
    <column class="w-full px-4 pt-3 pb-2">
        <pressable ref="supplier-submit" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="submit" a11y-label="Enregistrer">
            @if ($loading)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-[16] text-theme-on-primary">Enregistrer</text>
            @endif
        </pressable>
    </column>
</native:bottom-bar>
