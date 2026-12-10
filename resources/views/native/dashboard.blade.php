@php($money = fn ($amount, int $decimals = 2) => \App\Support\Money::format($amount ?? 0, null, $decimals))
<refreshable @refresh="refresh">
    <column fill class="bg-theme-background px-4 py-4 gap-4">
        <text ref="dashboard-greeting" class="text-3xl text-theme-on-background" font="heading">
            {{ filled($firstName) ? 'Bonjour '.$firstName : 'Bonjour' }}
        </text>

        {{-- native:model comes before @change so its expanded `_change` attr
        (silent __syncProperty write) is overwritten by @change's `_change`
        (setDayScope callback) rather than the other way around — PHP array
        literals resolve duplicate keys last-wins. --}}
        <button-group ref="dashboard-day-scope" native:model="dayScope" @change="setDayScope" :options="['Aujourd\'hui', 'Hier']" class="w-full" />

        @if ($syncStatus === 'failed')
            <row ref="dashboard-sync-failed" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">
                    {{ filled($syncError) ? $syncError : 'La dernière synchronisation a échoué. Les données peuvent être obsolètes.' }}
                </text>
            </row>
        @elseif ($syncStatus === 'syncing')
            <row ref="dashboard-sync-syncing" class="w-full items-center gap-2 rounded-2xl bg-theme-surface px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-on-surface-variant">Synchronisation en cours…</text>
            </row>
        @endif

        @if ($lastApiError)
            <row ref="dashboard-error" class="w-full items-center gap-2 rounded-2xl bg-theme-destructive/15 px-4 py-[10]">
                <text class="flex-1 text-sm text-theme-destructive">{{ $lastApiError }}</text>
            </row>
        @endif

        {{-- Revenue of the day: the ink hero tile with its figure in lime and the hour-by-hour bars. --}}
        @if ($metrics !== null)
            <column ref="dashboard-hero" class="w-full gap-3 rounded-[28] bg-theme-primary p-5">
                <text ref="dashboard-hero-day-label" class="text-xs font-medium text-theme-on-primary">{{ $this->dayLabel() }}</text>
                <text ref="dashboard-hero-revenue" class="text-5xl text-theme-secondary" font="heading" content-transition="numeric">
                    {{ $money($metrics['revenue_today'] ?? 0, 0) }}
                </text>
                <text class="text-sm text-theme-on-primary">{{ $metrics['orders_today'] ?? 0 }} commandes</text>
                @if ($hourlyRevenue !== null && array_sum($hourlyRevenue) > 0)
                    <canvas class="w-full h-[48]">
                        <row class="w-full h-full items-end justify-between gap-[2]">
                            @foreach ($hourlyRevenue as $hour => $value)
                                <rect ref="dashboard-hourly-bar-{{ $hour }}" class="flex-1 rounded-sm bg-theme-secondary" height="{{ $this->hourlyBarHeight($value) }}" a11y-label="{{ $hour }} h — {{ $money($value) }}" />
                            @endforeach
                        </row>
                    </canvas>
                @endif
            </column>
        @endif

        @if ($insights !== null && (filled($insights['synthesis'] ?? null) || ! empty($insights['items'])))
            <column ref="dashboard-insights" class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                <row class="items-center rounded-full bg-[#D4F25C] px-[10] py-[3]">
                    <text class="text-xs font-semibold text-[#17170F]">À retenir · {{ mb_strtolower($this->dayLabel()) }}</text>
                </row>
                @if (filled($insights['synthesis'] ?? null))
                    <text ref="dashboard-insights-synthesis" class="text-base text-theme-on-surface">{{ $insights['synthesis'] }}</text>
                @endif
                @foreach ($insights['items'] ?? [] as $insight)
                    <row ref="dashboard-insight-{{ $loop->index }}" class="w-full items-start gap-2">
                        <text class="text-sm {{ match ($insight['tone'] ?? 'info') { 'positive' => 'text-theme-success', 'negative' => 'text-theme-destructive', 'warning' => 'text-theme-accent', default => 'text-theme-on-surface-variant' } }}">●</text>
                        <text class="flex-1 text-sm text-theme-on-surface">{{ $insight['text'] }}</text>
                    </row>
                @endforeach
            </column>
        @endif

        @if ($widgets !== null && ($widgets['ca_forecast_percent'] ?? null) !== null)
            <column class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                <row class="w-full justify-between">
                    <text class="text-sm font-semibold text-theme-on-surface">Prévision du jour</text>
                    <text class="text-sm text-theme-on-surface" font="heading-bold">{{ $widgets['ca_forecast_percent'] }} %</text>
                </row>
                <progress-bar ref="dashboard-forecast-progress" value="{{ min($widgets['ca_forecast_percent'], 100) / 100 }}" class="w-full" />
                <text class="text-xs text-theme-on-surface-variant">objectif : {{ $money($widgets['ca_forecast_predicted'] ?? 0, 0) }}</text>
            </column>
        @elseif ($widgets !== null && array_key_exists('ca_forecast_percent', $widgets) && $metrics !== null)
            <text ref="dashboard-forecast-unavailable" class="text-xs text-theme-on-surface-variant">Prévision indisponible</text>
        @endif

        {{-- Day figures: lime, coral then cream tiles, each left out when its page is not readable (null). --}}
        @if ($metrics !== null || $widgets !== null)
            <row class="w-full gap-3">
                @if ($metrics !== null)
                    <column class="flex-1 gap-2 rounded-[28] bg-[#D4F25C] p-4">
                        <text class="text-xs font-medium text-[#2C3509]">CA 30 jours</text>
                        <text ref="dashboard-period-revenue" class="text-2xl text-[#17170F]" font="heading" content-transition="numeric">{{ $this->formattedRevenuePeriod() }}</text>
                        <text class="text-xs text-[#2C3509]">{{ $metrics['orders_period'] ?? 0 }} commandes</text>
                    </column>
                @endif
                @if (($widgets['avg_cart'] ?? null) !== null)
                    <column class="flex-1 gap-2 rounded-[28] bg-[#FF6B4A] p-4">
                        <text class="text-xs font-medium text-[#3B140B]">Panier moyen</text>
                        <text ref="dashboard-avg-cart-value" class="text-2xl text-[#17170F]" font="heading" content-transition="numeric">{{ $money($widgets['avg_cart']) }}</text>
                        @if (($widgets['avg_cart_change'] ?? null) !== null)
                            <text ref="dashboard-avg-cart-change" class="text-xs font-semibold text-[#17170F]">
                                {{ $widgets['avg_cart_change'] >= 0 ? '+' : '' }}{{ number_format($widgets['avg_cart_change'], 1, ',', ' ') }} %
                            </text>
                        @endif
                    </column>
                @endif
            </row>
            <row class="w-full gap-3">
                @if (($widgets['new_customers'] ?? null) !== null)
                    <column class="flex-1 gap-2 rounded-[28] bg-theme-surface p-4">
                        <text class="text-xs font-medium text-theme-on-surface-variant">Nouveaux clients</text>
                        <text ref="dashboard-new-customers-value" class="text-2xl text-theme-on-surface" font="heading" content-transition="numeric">{{ $widgets['new_customers'] }}</text>
                    </column>
                @endif
                @if (($widgets['week_revenue'] ?? null) !== null)
                    <column class="flex-1 gap-2 rounded-[28] bg-theme-surface p-4">
                        <text class="text-xs font-medium text-theme-on-surface-variant">Tendance semaine</text>
                        <text ref="dashboard-week-trend-value" class="text-2xl {{ ($widgets['week_trend'] ?? 0) >= 0 ? 'text-theme-success' : 'text-theme-destructive' }}" font="heading">
                            {{ ($widgets['week_trend'] ?? null) !== null ? (($widgets['week_trend'] >= 0 ? '+' : '').number_format($widgets['week_trend'], 1, ',', ' ').' %') : '—' }}
                        </text>
                        <text class="text-xs text-theme-on-surface-variant">{{ $money($widgets['week_revenue'], 0) }}</text>
                    </column>
                @endif
            </row>
        @endif

        @if ($this->leadGoal() !== null)
            @php($goal = $this->leadGoal())
            <column ref="dashboard-goal" class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                <text class="text-xs font-medium text-theme-on-surface-variant">Objectif · {{ $goal['name'] }}</text>
                <text class="text-3xl text-theme-on-surface" font="heading">{{ number_format($goal['current_period']['percent'], 0, ',', ' ') }} %</text>
                <progress-bar value="{{ min($goal['current_period']['percent'], 100) / 100 }}" class="w-full" />
                <text class="text-xs text-theme-on-surface-variant">
                    {{ $goal['metric'] === 'revenue' ? \App\Support\Money::format($goal['current_period']['actual'] ?? 0, $goal['currency'] ?? null, 0) : ($goal['current_period']['actual'] ?? 0) }}
                    sur {{ $goal['metric'] === 'revenue' ? \App\Support\Money::format($goal['current_period']['target'] ?? 0, $goal['currency'] ?? null, 0) : ($goal['current_period']['target'] ?? 0) }}
                </text>
            </column>
        @endif

        @if ($revenueAtRisk !== null && $revenueAtRisk > 0)
            <column ref="dashboard-revenue-at-risk" class="w-full gap-1 rounded-3xl bg-[#FFE1D8] p-4">
                <text class="text-xs font-medium text-[#A8321A]">Ruptures J+7</text>
                <text class="text-xl text-[#17170F]" font="heading">{{ $money($revenueAtRisk, 0) }} de CA menacé</text>
            </column>
        @endif

        @if ($nextEvent !== null)
            <row ref="dashboard-next-event" class="w-full items-center justify-between rounded-3xl bg-[#FF6B4A] p-4">
                <text class="flex-1 text-base font-semibold text-[#17170F]">{{ $nextEvent['name'] }}</text>
                <text class="text-2xl text-[#17170F]" font="heading">J−{{ $nextEvent['days'] }}</text>
            </row>
        @endif

        @if (($widgets['ads'] ?? null) !== null)
            <row ref="dashboard-ads" class="w-full gap-3">
                <column class="flex-1 gap-2 rounded-[28] bg-theme-surface p-4">
                    <text class="text-xs font-medium text-theme-on-surface-variant">Dépense pub · 7 j</text>
                    <text ref="dashboard-ad-spend" class="text-xl text-theme-on-surface" font="heading">{{ $money($widgets['ads']['ad_spend'], 0) }}</text>
                    @if (($widgets['ads']['ad_spend_change'] ?? null) !== null)
                        <text class="text-xs text-theme-on-surface-variant">{{ $widgets['ads']['ad_spend_change'] >= 0 ? '+' : '' }}{{ number_format($widgets['ads']['ad_spend_change'], 1, ',', ' ') }} %</text>
                    @endif
                </column>
                <column class="flex-1 gap-2 rounded-[28] bg-theme-surface p-4">
                    <text class="text-xs font-medium text-theme-on-surface-variant">Profit après publicité</text>
                    <text ref="dashboard-profit-after-ads" class="text-xl {{ $widgets['ads']['profit_after_ads'] >= 0 ? 'text-theme-on-surface' : 'text-theme-destructive' }}" font="heading">{{ $money($widgets['ads']['profit_after_ads'], 0) }}</text>
                    @if (($widgets['ads']['profit_after_ads_change'] ?? null) !== null)
                        <text class="text-xs text-theme-on-surface-variant">{{ $widgets['ads']['profit_after_ads_change'] >= 0 ? '+' : '' }}{{ number_format($widgets['ads']['profit_after_ads_change'], 1, ',', ' ') }} %</text>
                    @endif
                </column>
            </row>
        @endif

        @if (count($chartRevenue) > 0)
            <column ref="dashboard-chart" class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                <row class="w-full items-end justify-between">
                    <column class="gap-1">
                        <text class="text-xs font-medium text-theme-on-surface-variant">30 derniers jours</text>
                        <text ref="dashboard-chart-total" class="text-2xl text-theme-on-surface" font="heading">{{ $money($this->chartTotal(), 0) }}</text>
                    </column>
                    <text class="text-xs text-theme-on-surface-variant">moy. {{ $money($this->chartAveragePerDay(), 0) }}/j</text>
                </row>
                @if ($selectedBarIndex !== null)
                    <text ref="dashboard-chart-tooltip" class="text-xs text-theme-on-surface-variant">
                        {{ $chartLabels[$selectedBarIndex] ?? '' }} — {{ $money($chartRevenue[$selectedBarIndex] ?? 0) }}
                    </text>
                @endif
                <canvas class="w-full h-[80]">
                    <row class="w-full h-full items-end justify-between gap-1">
                        @foreach ($chartRevenue as $value)
                            <rect ref="dashboard-chart-bar-{{ $loop->index }}" class="flex-1 rounded-sm {{ $selectedBarIndex === $loop->index ? 'bg-theme-primary' : 'bg-theme-success/70' }}" height="{{ $this->barHeight($value) }}" a11y-label="{{ $chartLabels[$loop->index] ?? '' }} — {{ $money($value) }}" @press="selectBar({{ $loop->index }})" />
                        @endforeach
                    </row>
                </canvas>
            </column>
        @endif

        @if ($topProducts !== null)
            <column ref="dashboard-top-products" class="w-full gap-2 rounded-3xl bg-theme-surface p-4">
                <text class="text-xl text-theme-on-surface" font="heading">Top produits</text>
                @forelse ($topProducts as $rank => $product)
                    <row class="w-full items-center gap-3">
                        <row class="h-[32] w-[32] items-center justify-center rounded-full {{ match ($rank) { 0 => 'bg-theme-primary', 1 => 'bg-[#D4F25C]', 2 => 'bg-[#FF6B4A]', default => 'bg-theme-surface-variant' } }}">
                            <text class="text-sm {{ match ($rank) { 0 => 'text-theme-secondary', 1, 2 => 'text-[#17170F]', default => 'text-theme-on-surface' } }}" font="heading">{{ $rank + 1 }}</text>
                        </row>
                        @if (filled($product['image_url'] ?? null))
                            <image src="{{ $product['image_url'] }}" alt="{{ $product['name'] }}" class="h-[40] w-[40] rounded-xl" />
                        @endif
                        <column class="flex-1 gap-0">
                            <text ref="dashboard-top-product-{{ $product['product_id'] }}-name" class="text-sm {{ $rank === 0 ? 'font-bold' : 'font-medium' }} text-theme-on-surface">
                                {{ $product['name'] }}
                            </text>
                            @if (filled($product['category'] ?? null))
                                <text class="text-xs text-theme-on-surface-variant">{{ $product['category'] }}</text>
                            @endif
                        </column>
                        <column class="items-end gap-0">
                            <text class="text-sm font-semibold text-theme-on-surface">{{ $money($product['revenue']) }}</text>
                            <text class="text-xs text-theme-on-surface-variant">{{ $product['quantity'] }} vendu(s)</text>
                        </column>
                    </row>
                @empty
                    <text ref="dashboard-top-products-empty" class="text-sm text-theme-on-surface-variant">{{ $dayScope === 1 ? 'Aucune vente hier.' : "Aucune vente aujourd'hui." }}</text>
                @endforelse
            </column>
        @endif

        @if ($this->canSeeForecasts())
            <native:forecast-section />
        @endif
    </column>
</refreshable>
