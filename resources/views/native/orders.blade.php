@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\Orders')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $kpiIcons = [
        'bag' => [Ios::Bag, AndroidOutlined::ShoppingBag],
        'cancel' => [Ios::Xmark, AndroidOutlined::Close],
        'cart' => [Ios::CartCircle, AndroidOutlined::ShoppingCart],
        'card' => [Ios::Creditcard, AndroidOutlined::CreditCard],
    ];
    $payments = $this->paymentBreakdown();
    $visibleOrders = $this->visibleOrders();
@endphp
<refreshable fill @refresh="refresh">
    <column class="w-full px-5 pt-2 pb-6 gap-4">
        @include('native.partials.tab-header')

        <text font="display" class="text-[28] leading-[1.15] tracking-tight text-theme-on-background">Ventes</text>

        @include('native.partials.sales-sections', ['active' => 'orders'])

        @if ($lastApiError)
            <row ref="orders-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        @include('native.partials.segmented', [
            'ref' => 'orders-period',
            'options' => array_values(Orders::PERIODS),
            'selected' => $this->periodIndex(),
            'method' => 'setPeriod',
            'height' => 34,
        ])

        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm p-[14]">
                        <row class="w-full items-center justify-between">
                            <text font="medium" class="text-xs uppercase tracking-wide text-theme-on-surface-variant">{{ $kpi['label'] }}</text>
                            <column class="h-[26] w-[26] items-center justify-center rounded-lg bg-theme-{{ $kpi['soft'] }}">
                                <native:icon :ios="$kpiIcons[$kpi['icon']][0]" :android="$kpiIcons[$kpi['icon']][1]" :size="14" class="text-theme-{{ $kpi['fg'] }}" />
                            </column>
                        </row>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="bold" class="mt-[6] text-[21] tracking-tight text-theme-on-surface" :max-lines="1">{{ $kpi['value'] }}</text>
                        <text class="mt-1 text-xs leading-[16px] text-theme-on-surface-variant">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        <column class="w-full">
            <row class="w-full gap-2">
                <row class="flex-1 h-[44] items-center gap-[10] rounded-xl border border-theme-outline bg-theme-surface pl-[14] pr-3">
                    <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
                    <native:bare-text-input ref="orders-search" native:model.debounce.400ms="search" placeholder="Réf., client, produit…" a11y-label="Rechercher une commande" class="flex-1 text-[15]" />
                </row>
                <pressable ref="orders-filters" class="h-[44] w-[44] items-center justify-center rounded-full border {{ $carrierFilter || $paymentFilter ? 'border-theme-primary bg-theme-primary-soft' : 'border-theme-outline bg-theme-surface' }}" @press="openFilters" a11y-label="Filtres : transporteur, paiement">
                    <native:icon :ios="Ios::SliderHorizontal3" :android="AndroidOutlined::Tune" :size="20" class="text-theme-on-surface" />
                </pressable>
            </row>

            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-3">
                <row class="gap-2">
                    @foreach ($this->statusChips() as $chip)
                        @php $isActive = $chip['key'] === $statusFilter; @endphp
                        <pressable ref="orders-status-{{ $chip['key'] }}" class="h-[32] px-3 items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="setStatusFilter('{{ $chip['key'] }}')" a11y-label="{{ $chip['label'] }}">
                            <row class="items-center gap-[6]">
                                <column class="h-[6] w-[6] rounded-full bg-theme-{{ $chip['dot'] }}" />
                                <text font="semibold" class="text-xs {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $chip['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>

            <column ref="orders-list" class="{{ $card }} mt-3">
                @forelse ($visibleOrders as $order)
                    <pressable ref="order-{{ $order['id'] }}" class="w-full px-[14] py-[13]" @press="openOrder({{ $order['id'] }})">
                        <row class="w-full items-center gap-3">
                            <column class="h-[40] w-[40] items-center justify-center rounded-full bg-theme-{{ $order['avatar'] }}">
                                <text font="bold" class="text-[13] text-theme-on-surface">{{ $order['initials'] }}</text>
                            </column>
                            <column class="flex-1 gap-[2]">
                                <text font="semibold" class="text-sm text-theme-on-surface" :max-lines="1">{{ $order['client'] }}</text>
                                <row class="items-center gap-1">
                                    <text class="font-mono text-xs text-theme-on-surface-variant">{{ $order['reference'] }}</text>
                                    <text class="text-xs text-theme-on-surface-variant">· {{ $order['day'] }}</text>
                                </row>
                            </column>
                            <column class="items-end gap-[3]">
                                <text ref="order-{{ $order['id'] }}-total" font="bold" class="text-sm text-theme-on-surface">{{ $order['amount'] }}</text>
                                <row ref="order-{{ $order['id'] }}-badge" class="items-center gap-1 rounded-[5] bg-theme-{{ $order['status']['soft'] }} px-[6] py-[1]">
                                    <column class="h-[5] w-[5] rounded-full bg-theme-{{ $order['status']['dot'] }}" />
                                    <text ref="order-{{ $order['id'] }}-status" font="semibold" class="text-[11] text-theme-{{ $order['status']['fg'] }}">{{ $order['status']['label'] }}</text>
                                </row>
                            </column>
                        </row>
                    </pressable>
                    @unless ($loop->last)
                        <column class="w-full h-[1] bg-theme-outline" />
                    @endunless
                @empty
                    <text ref="orders-empty" class="p-4 text-sm text-theme-on-surface-variant">Aucune commande ne correspond.</text>
                @endforelse
            </column>

            @if ($this->hasMoreOrders())
                <pressable ref="orders-load-more" class="w-full h-[44] mt-[10] items-center justify-center rounded-xl border border-theme-outline bg-theme-surface" @press="showMore">
                    <text font="semibold" class="text-sm text-theme-ink-muted">Voir plus de commandes</text>
                </pressable>
            @endif
        </column>

        @if ($orders !== [])
            <text font="bold" class="mt-2 text-lg tracking-tight text-theme-on-background">Analyses</text>

            <column ref="orders-payments" class="{{ $card }} p-4">
                <text font="semibold" class="text-base text-theme-on-surface">Moyens de paiement</text>
                <row class="w-full mt-[14] items-center gap-[18]">
                    <native:lumexio-chart
                        ref="orders-payments-chart"
                        type="donut"
                        :labels="array_column($payments, 'name')"
                        :series="[['data' => array_column($payments, 'count')]]"
                        :palette="array_column($payments, 'color')"
                        :legend="false"
                        total-label="commandes"
                        :inner-radius="0.7"
                        a11y-label="Répartition des commandes par moyen de paiement"
                        class="h-[136] w-[136]"
                    />
                    <column class="flex-1 gap-2">
                        @foreach ($payments as $payment)
                            <row class="w-full items-center gap-2">
                                <column class="h-[8] w-[8] rounded-full bg-[{{ $payment['color'] }}]" />
                                <text class="flex-1 text-[13] text-theme-ink-muted" :max-lines="1">{{ $payment['name'] }}</text>
                                <text font="semibold" class="text-[13] text-theme-on-surface">{{ $payment['percent'] }} %</text>
                            </row>
                        @endforeach
                    </column>
                </row>
            </column>

            <column ref="orders-carriers" class="{{ $card }} p-4">
                <row class="w-full items-center justify-between gap-2">
                    <text font="semibold" class="text-base text-theme-on-surface">Transporteurs</text>
                    <row class="gap-[2] p-[3] rounded-[9] bg-theme-surface-variant">
                        @foreach (['% cmd', 'Frais de port'] as $mode => $label)
                            <pressable ref="orders-carrier-mode-{{ $mode }}" class="h-[28] px-[10] items-center justify-center rounded-[7] {{ $mode === $carrierMode ? 'bg-theme-surface shadow-sm' : '' }}" @press="setCarrierMode({{ $mode }})">
                                <text font="{{ $mode === $carrierMode ? 'semibold' : 'medium' }}" class="text-xs {{ $mode === $carrierMode ? 'text-theme-on-surface' : 'text-theme-on-surface-variant' }}">{{ $label }}</text>
                            </pressable>
                        @endforeach
                    </row>
                </row>
                <column class="w-full mt-3 gap-3">
                    @foreach ($this->carrierRows() as $carrier)
                        <column class="w-full">
                            <row class="w-full justify-between">
                                <text font="semibold" class="text-[13] text-theme-on-surface">{{ $carrier['name'] }}</text>
                                <text font="bold" class="text-[13] text-theme-on-surface">{{ $carrier['value'] }}</text>
                            </row>
                            <row class="w-full h-[8] mt-[6] rounded-full bg-theme-surface-variant">
                                @include('native.partials.bar-fill', ['percent' => $carrier['percent'], 'class' => 'h-full rounded-full bg-theme-chart'])
                            </row>
                        </column>
                    @endforeach
                </column>
            </column>
        @endif

        <native:bottom-sheet ref="orders-filters-sheet" :visible="$filtersOpen" detents="medium,large" @dismiss="closeFilters">
            <column class="w-full px-5 pt-[28] pb-[32] gap-4">
                <row class="w-full items-center justify-between">
                    <text font="bold" class="text-[19] text-theme-on-surface">Filtres</text>
                    <pressable ref="orders-filters-reset" class="py-[6]" @press="resetFilters">
                        <text font="semibold" class="text-[13] text-theme-primary-fg">Réinitialiser</text>
                    </pressable>
                </row>
                @foreach (['Transporteur' => ['carrier', 'filterCarrier', $carrierFilter], 'Paiement' => ['payment', 'filterPayment', $paymentFilter]] as $title => [$field, $method, $current])
                    <column class="w-full gap-2">
                        <text font="semibold" class="text-xs uppercase tracking-wider text-theme-on-surface-variant">{{ $title }}</text>
                        <row class="w-full flex-wrap gap-2">
                            @foreach (collect($orders)->pluck($field)->unique()->sort()->values() as $value)
                                <pressable class="h-[32] px-3 items-center justify-center rounded-full border {{ $current === $value ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}" @press="{{ $method }}('{{ addslashes($value) }}')">
                                    <text font="semibold" class="text-xs {{ $current === $value ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $value }}</text>
                                </pressable>
                            @endforeach
                        </row>
                    </column>
                @endforeach
                <pressable ref="orders-filters-apply" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="closeFilters">
                    <text font="semibold" class="text-[15] text-theme-on-primary">Voir {{ count($this->filteredOrders()) }} commandes</text>
                </pressable>
            </column>
        </native:bottom-sheet>

        <native:bottom-sheet ref="order-detail-sheet" :visible="$selectedOrder !== null" detents="large" @dismiss="closeOrder">
            @if ($selectedOrder)
                @php
                    $orderDate = \Carbon\Carbon::parse($selectedOrder['order_date'])->setTimezone(config('app.timezone'));
                    $customer = $selectedOrder['customer'] ?? null;
                    $client = $customer ? trim($customer['firstname'].' '.$customer['lastname']) : 'Client invité';
                    $tone = Orders::STATUS_TYPES[$this->statusType(['status_label' => $selectedOrder['status_label'] ?? ''])];
                @endphp
                <column class="w-full px-5 pt-[10] pb-[34]">
                    <row class="w-full items-start justify-between gap-[10]">
                        <column class="flex-1">
                            <row class="items-center gap-[6]">
                                <text font="bold" class="text-xl text-theme-on-surface">Commande</text>
                                <text ref="order-detail-reference" font="bold" class="font-mono text-xl text-theme-on-surface">{{ $selectedOrder['reference'] }}</text>
                            </row>
                            <text class="mt-1 text-[13] text-theme-on-surface-variant">{{ $orderDate->format('d/m') }} à {{ $orderDate->format('H:i') }}@if (filled($selectedOrder['invoice_date'] ?? null)) · Facture le {{ \Carbon\Carbon::parse($selectedOrder['invoice_date'])->format('d/m') }}@endif</text>
                        </column>
                        <row class="items-center gap-1 rounded-md bg-theme-{{ $tone['soft'] }} px-2 py-[2]">
                            <column class="h-[6] w-[6] rounded-full bg-theme-{{ $tone['dot'] }}" />
                            <text font="semibold" class="text-xs text-theme-{{ $tone['fg'] }}">{{ $tone['label'] }}</text>
                        </row>
                    </row>
                    <row class="w-full mt-[14] items-center gap-[10] rounded-xl bg-theme-surface-variant p-3">
                        <column class="h-[36] w-[36] items-center justify-center rounded-full bg-theme-primary-soft">
                            <text font="bold" class="text-[13] text-theme-on-surface">{{ $this->initials($client) }}</text>
                        </column>
                        <text font="semibold" class="flex-1 text-sm text-theme-on-surface" :max-lines="1">{{ $client }}</text>
                        <text class="text-xs text-theme-on-surface-variant">{{ collect([$selectedOrder['carrier_name'] ?? null, $selectedOrder['payment_method'] ?? null])->filter()->implode(' · ') }}</text>
                    </row>
                    <column class="w-full mt-3">
                        @foreach ($selectedOrder['items'] ?? [] as $item)
                            <row class="w-full justify-between gap-2 py-[9]">
                                <row class="flex-1 gap-1">
                                    <text class="text-sm text-theme-on-surface-variant">{{ $item['quantity'] }} ×</text>
                                    <text class="flex-1 text-sm text-theme-on-surface" :max-lines="2">{{ $item['product_name'] }}</text>
                                </row>
                                <text font="semibold" class="text-sm text-theme-on-surface">{{ Money::format($item['total_price_tax_excl'] ?? $item['total_price'] ?? 0) }}</text>
                            </row>
                            <column class="w-full h-[1] bg-theme-outline" />
                        @endforeach
                    </column>
                    <row class="w-full mt-[14] gap-2">
                        <column class="flex-1 rounded-[10] bg-theme-surface-variant p-[10]">
                            <text class="text-[11] text-theme-on-surface-variant">Total HT</text>
                            <text font="bold" class="mt-[2] text-[15] text-theme-on-surface">{{ Money::format($selectedOrder['total_paid_tax_excl'] ?? 0) }}</text>
                        </column>
                        <column class="flex-1 rounded-[10] bg-theme-surface-variant p-[10]">
                            <text class="text-[11] text-theme-on-surface-variant">Livraison</text>
                            <text font="bold" class="mt-[2] text-[15] text-theme-on-surface">{{ (float) ($selectedOrder['total_shipping'] ?? 0) > 0 ? Money::format($selectedOrder['total_shipping']) : 'Offerte' }}</text>
                        </column>
                        <column class="flex-1 rounded-[10] bg-theme-success-soft p-[10]">
                            <text class="text-[11] text-theme-success-fg">Marge nette</text>
                            <text ref="order-detail-margin" font="bold" class="mt-[2] text-[15] text-theme-success-fg">{{ Money::format($selectedOrder['margin'] ?? 0) }}</text>
                        </column>
                    </row>
                    <pressable ref="order-detail-close" class="w-full h-[50] mt-4 items-center justify-center rounded-[14] border border-theme-outline bg-theme-surface" @press="closeOrder">
                        <text font="semibold" class="text-[15] text-theme-on-surface">Fermer</text>
                    </pressable>
                </column>
            @endif
        </native:bottom-sheet>

        @include('native.partials.shop-switcher-sheet')
        @include('native.partials.account-sheet', [
            'accountInitials' => $this->accountInitials(),
            'accountName' => $this->accountName(),
            'accountEmail' => $this->accountEmail(),
        ])
    </column>
</refreshable>
