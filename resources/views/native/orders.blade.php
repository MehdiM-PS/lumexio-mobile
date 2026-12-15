@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@use('App\NativeComponents\Screens\Orders')
@php
    $card = 'w-full rounded-[22] bg-theme-surface';
    $kpiIcons = [
        'bag' => [Ios::Bag, AndroidOutlined::ShoppingBag],
        'cancel' => [Ios::Xmark, AndroidOutlined::Close],
        'cart' => [Ios::CartCircle, AndroidOutlined::ShoppingCart],
        'card' => [Ios::Creditcard, AndroidOutlined::CreditCard],
    ];
    $payments = $this->paymentBreakdown();
    $visibleOrders = $this->visibleOrders();
@endphp
@include('native.partials.tab-nav-bar', ['title' => 'Ventes'])

<refreshable fill @refresh="refresh">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.sales-sections', ['active' => 'orders'])

        @if ($lastApiError)
            <row ref="orders-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::WifiExclamationmark" :android="AndroidOutlined::WifiOff" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <native:button-group ref="orders-period" class="w-full mt-1" :options="array_values(Orders::PERIODS)" :value="$this->periodIndex()" @change="setPeriod" a11y-label="Période" />

        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'orders-loading', 'class' => '-mt-[7] -mb-[8]'])

        @foreach (array_chunk($this->kpis(), 2) as $kpiRow)
            <row class="w-full gap-3">
                @foreach ($kpiRow as $kpi)
                    <column class="flex-1 rounded-[20] bg-theme-surface p-[14]">
                        <row class="w-full items-center gap-[6]">
                            <native:icon :ios="$kpiIcons[$kpi['icon']][0]" :android="$kpiIcons[$kpi['icon']][1]" :size="13" class="text-theme-{{ $kpi['fg'] }}" />
                            <text font="semibold" class="flex-1 text-[13] text-theme-on-surface-variant" :max-lines="1">{{ $kpi['label'] }}</text>
                        </row>
                        <text content-transition="numeric" animate-duration="450" animate-easing="ease-out" font="display" class="mt-[6] text-[24] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ $kpi['value'] }}</text>
                        <text class="mt-[2] text-[13] leading-[17px] text-theme-on-surface-variant">{{ $kpi['hint'] }}</text>
                    </column>
                @endforeach
            </row>
        @endforeach

        <column class="w-full">
            <row class="w-full gap-2">
                <row class="flex-1 h-[44] items-center gap-2 rounded-full bg-theme-surface pl-[14] pr-3">
                    <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="17" class="text-theme-on-surface-variant" />
                    <native:bare-text-input ref="orders-search" native:model.debounce.400ms="search" placeholder="Réf., client, produit…" a11y-label="Rechercher une commande" class="flex-1 text-[15]" />
                </row>
                <pressable ref="orders-filters" class="h-[44] w-[44] items-center justify-center rounded-full {{ $carrierFilter || $paymentFilter ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="openFilters" a11y-label="Filtres : transporteur, paiement{{ $carrierFilter || $paymentFilter ? ', actifs' : '' }}">
                    <native:icon :ios="Ios::Line3HorizontalDecrease" :android="AndroidOutlined::FilterList" :size="19" class="{{ $carrierFilter || $paymentFilter ? 'text-theme-surface' : 'text-theme-on-surface' }}" />
                </pressable>
            </row>

            <scroll-view axis="horizontal" :shows-indicators="false" class="w-full mt-3">
                <row class="gap-2">
                    @foreach ($this->statusChips() as $chip)
                        @php $isActive = $chip['key'] === $statusFilter; @endphp
                        <pressable ref="orders-status-{{ $chip['key'] }}" class="h-[34] px-[14] items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}" @press="setStatusFilter('{{ $chip['key'] }}')" a11y-label="{{ $chip['label'] }}{{ $isActive ? ', sélectionné' : '' }}">
                            <row class="items-center gap-[6]">
                                <column class="h-[7] w-[7] rounded-full bg-theme-{{ $chip['dot'] }}" />
                                <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $chip['label'] }}</text>
                            </row>
                        </pressable>
                    @endforeach
                </row>
            </scroll-view>

            <column ref="orders-list" class="{{ $card }} mt-3 {{ $loading ? 'opacity-50' : '' }}">
                @forelse ($visibleOrders as $order)
                    @unless ($loop->first)
                        <column class="h-[1] ml-[68] bg-theme-outline" />
                    @endunless
                    <pressable ref="order-{{ $order['id'] }}" class="w-full px-4 py-[11]" @press="openOrder({{ $order['id'] }})" a11y-label="Commande {{ $order['reference'] }}, {{ $order['client'] }}, {{ $order['amount'] }}, {{ $order['status']['label'] }}">
                        <row class="w-full items-center gap-3">
                            <column class="h-[40] w-[40] items-center justify-center rounded-full bg-theme-{{ $order['avatar'] }}">
                                <text font="bold" class="text-[13] text-theme-on-surface">{{ $order['initials'] }}</text>
                            </column>
                            <column class="flex-1 gap-[2]">
                                <text font="medium" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $order['client'] }}</text>
                                <row class="items-center gap-1">
                                    <text class="font-mono text-[13] text-theme-on-surface-variant">{{ $order['reference'] }}</text>
                                    <text class="text-[13] text-theme-on-surface-variant">· {{ $order['day'] }}</text>
                                </row>
                            </column>
                            <column class="items-end gap-[3]">
                                @if ($openingOrder && $openingOrderId === $order['id'])
                                    <activity-indicator ref="order-{{ $order['id'] }}-opening" size="small" />
                                @else
                                    <text ref="order-{{ $order['id'] }}-total" font="display" class="text-[16] tracking-tight text-theme-on-surface">{{ $order['amount'] }}</text>
                                @endif
                                <row ref="order-{{ $order['id'] }}-badge" class="items-center gap-1 rounded-full bg-theme-{{ $order['status']['soft'] }} px-[7] py-[1]">
                                    <column class="h-[5] w-[5] rounded-full bg-theme-{{ $order['status']['dot'] }}" />
                                    <text ref="order-{{ $order['id'] }}-status" font="semibold" class="text-[11] text-theme-{{ $order['status']['fg'] }}">{{ $order['status']['label'] }}</text>
                                </row>
                            </column>
                        </row>
                    </pressable>
                @empty
                    <text ref="orders-empty" class="p-4 text-[15] text-theme-on-surface-variant">Aucune commande ne correspond.</text>
                @endforelse
            </column>

            @if ($this->hasMoreOrders())
                <pressable ref="orders-load-more" class="w-full h-[44] mt-3 items-center justify-center rounded-full bg-theme-surface" @press="showMore">
                    <text font="semibold" class="text-[15] text-theme-primary-fg">Voir plus de commandes</text>
                </pressable>
            @endif
        </column>

        @if ($orders !== [])
            @include('native.partials.section-header', ['title' => 'Moyens de paiement'])
            <column ref="orders-payments" class="{{ $card }} p-4">
                <row class="w-full items-center gap-[18]">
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
                                <text class="flex-1 text-[14] text-theme-ink-muted" :max-lines="1">{{ $payment['name'] }}</text>
                                <text font="semibold" class="text-[14] text-theme-on-surface">{{ $payment['percent'] }} %</text>
                            </row>
                        @endforeach
                    </column>
                </row>
            </column>

            @include('native.partials.section-header', ['title' => 'Transporteurs'])
            <column ref="orders-carriers" class="{{ $card }} p-4">
                <native:button-group ref="orders-carrier-mode" class="w-full" :options="['% des commandes', 'Frais de port']" :value="$carrierMode" @change="setCarrierMode" a11y-label="Mesure des transporteurs" />
                <column class="w-full mt-4 gap-3">
                    @foreach ($this->carrierRows() as $carrier)
                        <column class="w-full">
                            <row class="w-full justify-between">
                                <text class="text-[15] text-theme-on-surface">{{ $carrier['name'] }}</text>
                                <text font="semibold" class="text-[15] text-theme-on-surface">{{ $carrier['value'] }}</text>
                            </row>
                            <row class="w-full h-[8] mt-[6] rounded-full bg-theme-surface-variant">
                                @include('native.partials.bar-fill', ['percent' => $carrier['percent'], 'class' => 'h-full rounded-full bg-theme-chart'])
                            </row>
                        </column>
                    @endforeach
                </column>
            </column>
        @endif

        <native:bottom-sheet ref="orders-filters-sheet" :visible="$filtersOpen" detents="medium,large" title="Filtres" close-label="Fermer" @dismiss="closeFilters">
            <column class="w-full px-4 pt-2 pb-8 gap-5">
                @foreach (['Transporteur' => ['carrier', 'filterCarrier', $carrierFilter], 'Paiement' => ['payment', 'filterPayment', $paymentFilter]] as $title => [$field, $method, $current])
                    <column class="w-full gap-2">
                        <text font="semibold" class="px-1 text-[13] text-theme-on-surface-variant">{{ $title }}</text>
                        <row class="w-full flex-wrap gap-2">
                            @foreach (collect($orders)->pluck($field)->unique()->sort()->values() as $value)
                                <pressable class="h-[34] px-[14] items-center justify-center rounded-full {{ $current === $value ? 'bg-theme-on-surface' : 'bg-theme-surface-variant' }}" @press="{{ $method }}('{{ addslashes($value) }}')" a11y-label="{{ $value }}{{ $current === $value ? ', sélectionné' : '' }}">
                                    <text font="{{ $current === $value ? 'semibold' : 'medium' }}" class="text-[14] {{ $current === $value ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $value }}</text>
                                </pressable>
                            @endforeach
                        </row>
                    </column>
                @endforeach
                <column class="w-full gap-2">
                    <pressable ref="orders-filters-apply" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="closeFilters">
                        <text font="semibold" class="text-[16] text-theme-on-primary">Voir {{ count($this->filteredOrders()) }} commandes</text>
                    </pressable>
                    <pressable ref="orders-filters-reset" class="w-full h-[44] items-center justify-center" @press="resetFilters">
                        <text font="semibold" class="text-[16] text-theme-primary-fg">Réinitialiser</text>
                    </pressable>
                </column>
            </column>
        </native:bottom-sheet>

        <native:bottom-sheet ref="order-detail-sheet" :visible="$selectedOrder !== null" detents="large" :title="'Commande '.($selectedOrder['reference'] ?? '')" close-label="Fermer" @dismiss="closeOrder">
            @if ($selectedOrder)
                @php
                    $orderDate = \Carbon\Carbon::parse($selectedOrder['order_date'])->setTimezone(config('app.timezone'));
                    $customer = $selectedOrder['customer'] ?? null;
                    $client = $customer ? trim($customer['firstname'].' '.$customer['lastname']) : 'Client invité';
                    $tone = Orders::STATUS_TYPES[$this->statusType(['status_label' => $selectedOrder['status_label'] ?? ''])];
                @endphp
                <native:scroll-view class="w-full h-full">
                    <column class="w-full px-4 pt-2 pb-8 gap-4">
                        <row class="w-full items-center justify-between gap-[10] px-1">
                            <column class="flex-1 gap-[2]">
                                <text ref="order-detail-reference" font="semibold" class="font-mono text-[15] text-theme-on-surface">{{ $selectedOrder['reference'] }}</text>
                                <text class="text-[13] text-theme-on-surface-variant">{{ $orderDate->format('d/m') }} à {{ $orderDate->format('H:i') }}@if (filled($selectedOrder['invoice_date'] ?? null)) · Facture le {{ \Carbon\Carbon::parse($selectedOrder['invoice_date'])->format('d/m') }}@endif</text>
                            </column>
                            <row class="items-center gap-1 rounded-full bg-theme-{{ $tone['soft'] }} px-2 py-[3]">
                                <column class="h-[6] w-[6] rounded-full bg-theme-{{ $tone['dot'] }}" />
                                <text font="semibold" class="text-[13] text-theme-{{ $tone['fg'] }}">{{ $tone['label'] }}</text>
                            </row>
                        </row>

                        <row class="w-full items-center gap-3 rounded-[22] bg-theme-surface-variant px-4 py-3">
                            <column class="h-[40] w-[40] items-center justify-center rounded-full bg-theme-primary-soft">
                                <text font="bold" class="text-[14] text-theme-on-surface">{{ $this->initials($client) }}</text>
                            </column>
                            <column class="flex-1 gap-0">
                                <text font="medium" class="text-[16] text-theme-on-surface" :max-lines="1">{{ $client }}</text>
                                <text class="text-[13] text-theme-on-surface-variant">{{ collect([$selectedOrder['carrier_name'] ?? null, $selectedOrder['payment_method'] ?? null])->filter()->implode(' · ') }}</text>
                            </column>
                        </row>

                        <column class="w-full rounded-[22] bg-theme-surface-variant">
                            @foreach ($selectedOrder['items'] ?? [] as $item)
                                @unless ($loop->first)
                                    <column class="h-[1] ml-4 bg-theme-outline" />
                                @endunless
                                <row class="w-full items-center gap-2 px-4 py-[11]">
                                    <text class="text-[15] text-theme-on-surface-variant">{{ $item['quantity'] }} ×</text>
                                    <text class="flex-1 text-[15] text-theme-on-surface" :max-lines="2">{{ $item['product_name'] }}</text>
                                    <text font="semibold" class="text-[15] text-theme-on-surface">{{ Money::format($item['total_price_tax_excl'] ?? $item['total_price'] ?? 0) }}</text>
                                </row>
                            @endforeach
                        </column>

                        <row class="w-full gap-2">
                            <column class="flex-1 rounded-[16] bg-theme-surface-variant p-3">
                                <text class="text-[12] text-theme-on-surface-variant">Total HT</text>
                                <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-on-surface">{{ Money::format($selectedOrder['total_paid_tax_excl'] ?? 0) }}</text>
                            </column>
                            <column class="flex-1 rounded-[16] bg-theme-surface-variant p-3">
                                <text class="text-[12] text-theme-on-surface-variant">Livraison</text>
                                <text font="display" class="mt-[2] text-[17] tracking-tight text-theme-on-surface">{{ (float) ($selectedOrder['total_shipping'] ?? 0) > 0 ? Money::format($selectedOrder['total_shipping']) : 'Offerte' }}</text>
                            </column>
                            <column class="flex-1 rounded-[16] bg-[#D4F25C] p-3">
                                <text class="text-[12] text-[#17170F]">Marge nette</text>
                                <text ref="order-detail-margin" font="display" class="mt-[2] text-[17] tracking-tight text-[#17170F]">{{ Money::format($selectedOrder['margin'] ?? 0) }}</text>
                            </column>
                        </row>
                    </column>
                </native:scroll-view>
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
