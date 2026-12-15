{{--
    `back` (show-navigation-icon) IS required here, despite this screen only
    ever being reached via navigate() (i.e. always pushed). Source-verified
    (no on-device test — no simulator in this environment):

    - NativeRootStackRenderer.swift only draws a manual back chevron when
      `showBack && isRoot` — pushed levels (`isRoot == false`) get the
      chevron for free from SwiftUI's own NavigationStack, no prop needed.
    - BUT this screen is a top-level route with NO NativeLayout, so it
      publishes its own `native_root_stack` sentinel — a DIFFERENT
      NavigationStack from the tab it was pushed from (Orders, which
      renders via `native_root_tabs` + PerTabNavigationCoordinator).
    - NativeElementBridge.swift explicitly resets the singleton
      NavigationCoordinator (`isFreshStackMount` → `NavigationCoordinator
      .shared.reset()`) every time the root sentinel TYPE changes to
      `native_root_stack` from something else (tabs, WebView, nothing) —
      not just on the app's first-ever publish. Since this screen is
      always reached FROM the tabs chrome (Orders), every navigation here
      is a fresh stack mount: `rootUri` gets cleared, then
      NavigationCoordinator.swift's `receive()` seeds it from the very
      next uri it gets — OrderDetail's own. So this screen is `isRoot:
      true` on ITS stack on every visit, even though PHP's router
      considers it "pushed".
    - `isRoot: true` + `back` unset (defaults false) => NO chevron at all
      and no way back. Hence: explicit `back` here.
--}}
<top-bar title="{{ $order['reference'] ?? 'Commande' }}" back />

@php
    $money = fn ($amount) => \App\Support\Money::format($amount, 2);
    $group = 'w-full rounded-[22] bg-theme-surface';
    $caption = 'px-4 pt-2 text-[13] text-theme-on-surface-variant';
    $row = 'w-full items-center justify-between gap-3 px-4 py-[11]';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $customerName = ! empty($order['customer']) ? trim($order['customer']['firstname'].' '.$order['customer']['lastname']) : null;
@endphp
<refreshable fill @refresh="loadDetail">
<column class="w-full px-4 pt-2 pb-8 gap-3">
    @if ($lastApiError)
        <row ref="order-detail-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
            <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
        </row>
    @endif

    {{-- Summary header, as a Wallet transaction: the amount big, status and date under it. --}}
    <column class="w-full items-center gap-[6] pt-2 pb-1">
        <text font="display" class="text-[40] leading-none tracking-tight text-theme-on-background">{{ $money($order['total_paid'] ?? 0) }}</text>
        <row class="items-center gap-2">
            @if (! empty($order['status_label']))
                <row ref="order-detail-status-badge" class="items-center rounded-full px-[9] py-[3] bg-[{{ $order['status_color'] }}]">
                    <text ref="order-detail-status" font="semibold" class="text-[13] text-[{{ $order['status_text_color'] }}]">{{ $order['status_label'] }}</text>
                </row>
            @endif
            @if (! empty($order['order_date']))
                <text class="text-[15] text-theme-on-surface-variant">{{ \Carbon\Carbon::parse($order['order_date'])->format('d/m/Y H:i') }}</text>
            @endif
        </row>
    </column>

    <column class="{{ $group }}">
        <row class="{{ $row }}">
            <text class="text-[16] text-theme-on-surface">Référence</text>
            <text class="font-mono text-[16] text-theme-on-surface-variant">{{ $order['reference'] ?? '' }}</text>
        </row>
        @if ($customerName !== null)
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="text-[16] text-theme-on-surface">Client</text>
                <column class="flex-1 items-end gap-0">
                    <text class="text-[16] text-theme-on-surface-variant" :max-lines="1">{{ $customerName }}</text>
                    <text class="text-[13] text-theme-on-surface-variant" :max-lines="1">{{ $order['customer']['email'] }}</text>
                </column>
            </row>
        @endif
        @if (array_key_exists('attribution_channel', $order))
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text class="text-[16] text-theme-on-surface">Canal d'acquisition</text>
                <text ref="order-detail-channel" class="text-[16] text-theme-on-surface-variant">{{ \App\Support\AttributionChannel::label($order['attribution_channel']) }}</text>
            </row>
        @endif
    </column>

    @if (! empty($order['items']))
        <text class="{{ $caption }}">Articles</text>
        <column class="{{ $group }}">
            @foreach ($order['items'] as $item)
                @unless ($loop->first)
                    <column class="{{ $separator }}" />
                @endunless
                <row class="{{ $row }}">
                    <column class="flex-1 gap-0">
                        <text ref="order-detail-item-{{ $item['id'] }}-name" class="text-[16] text-theme-on-surface">{{ $item['product_name'] }}</text>
                        <text class="text-[13] text-theme-on-surface-variant">{{ $item['quantity'] }} × {{ $money($item['unit_price']) }}</text>
                    </column>
                    <text font="semibold" class="text-[16] text-theme-on-surface">{{ $money($item['total_price']) }}</text>
                </row>
            @endforeach
        </column>
    @endif

    <text class="{{ $caption }}">Total</text>
    <column class="{{ $group }}">
        <row class="{{ $row }}">
            <text class="text-[16] text-theme-on-surface">Total TTC</text>
            <text ref="order-detail-total-ttc" font="semibold" class="text-[16] text-theme-on-surface">{{ $money($order['total_paid'] ?? 0) }}</text>
        </row>
    </column>

    @if (array_key_exists('margin', $order))
        <text ref="order-detail-margin" class="{{ $caption }}">Marge nette</text>
        <column class="{{ $group }}">
            @foreach (['purchase_cost' => "Coût d'achat", 'shipping_cost' => 'Frais de livraison', 'payment_fee' => 'Frais de paiement', 'fixed_fee' => 'Frais fixes'] as $costKey => $costLabel)
                @if ((float) ($order[$costKey] ?? 0) > 0)
                    <row ref="order-detail-{{ $costKey }}" class="{{ $row }}">
                        <text class="text-[16] text-theme-on-surface">{{ $costLabel }}</text>
                        <text class="text-[16] text-theme-on-surface-variant">−{{ $money($order[$costKey]) }}</text>
                    </row>
                    <column class="{{ $separator }}" />
                @endif
            @endforeach
            {{-- Total HT sits directly above the Marge row (rather than up in
                 the Total group, next to TTC) because it — not TTC — is the
                 actual denominator of margin_rate. Keeping the two figures
                 adjacent lets a merchant verify margin / total_ht ≈ margin_rate
                 at a glance, instead of naturally trying margin / TTC and
                 concluding the math is broken. --}}
            <row class="{{ $row }}">
                <text class="text-[16] text-theme-on-surface">Total HT</text>
                <text ref="order-detail-total-ht" class="text-[16] text-theme-on-surface-variant">{{ $money($order['total_paid_tax_excl'] ?? 0) }}</text>
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }}">
                <text font="semibold" class="text-[16] text-theme-on-surface">Marge</text>
                <text ref="order-detail-margin-value" font="semibold" class="text-[16] {{ $order['margin'] >= 0 ? 'text-theme-success-fg' : 'text-theme-danger-fg' }}">{{ ($order['margin'] >= 0 ? '+' : '').$money($order['margin']) }}{{ $order['margin_rate'] !== null ? ' ('.number_format($order['margin_rate'], 1, ',', ' ').' %)' : '' }}</text>
            </row>
        </column>
    @endif
</column>
</refreshable>
