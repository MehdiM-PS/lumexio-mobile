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
    $label = 'text-sm text-theme-ink-muted';
    $field = 'w-full py-[14] px-[14] rounded-xl border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
@endphp
<scroll-view fill>
    <column class="w-full px-5 pt-3 pb-6 gap-4">
        @if ($lastApiError)
            <row ref="supplier-form-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-4 gap-[14]">
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Nom</text>
                <native:bare-text-input ref="supplier-name" native:model="name" keyboard="text" placeholder="Nom du fournisseur" a11y-label="Nom" class="{{ $field }}" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Contact</text>
                <native:bare-text-input ref="supplier-contact-name" native:model="contactName" keyboard="text" placeholder="Nom du contact" a11y-label="Contact" class="{{ $field }}" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Email</text>
                <native:bare-text-input ref="supplier-email" native:model="email" keyboard="email" placeholder="contact@fournisseur.com" a11y-label="Email" class="{{ $field }}" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Téléphone</text>
                <native:bare-text-input ref="supplier-phone" native:model="phone" keyboard="phone" placeholder="+33 1 23 45 67 89" a11y-label="Téléphone" class="{{ $field }}" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Adresse</text>
                <native:bare-text-input ref="supplier-address" native:model="address" keyboard="text" placeholder="Adresse postale" a11y-label="Adresse" class="{{ $field }}" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Délai de livraison (jours)</text>
                <native:bare-text-input ref="supplier-lead-time" native:model="leadTimeDays" keyboard="number" placeholder="15" a11y-label="Délai de livraison en jours" class="{{ $field }}" />
                <text class="text-xs text-theme-on-surface-variant">Vide : 15 jours par défaut. Les produits de ce fournisseur suivent ce délai.</text>
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Notes</text>
                <native:bare-text-input ref="supplier-notes" native:model="notes" keyboard="text" placeholder="Conditions, délais, remarques…" a11y-label="Notes" class="{{ $field }}" />
            </column>
        </column>
    </column>
</scroll-view>

<native:bottom-bar>
    <column class="w-full px-5 pt-[14] pb-2">
        <pressable ref="supplier-submit" class="w-full h-[52] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="submit" a11y-label="Enregistrer">
            @if ($loading)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-base text-theme-on-primary">Enregistrer</text>
            @endif
        </pressable>
    </column>
</native:bottom-bar>
