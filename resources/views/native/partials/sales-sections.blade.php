@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // Ventes' section chips (mockup: "Sections ventes"). Each section is its
    // own screen under /sales so the Ventes tab stays highlighted; a chip
    // replaces the current section rather than stacking it.
    // Param: $active — the current section's key.
    $salesSections = [
        'revenue' => ['label' => 'CA & ventes', 'url' => '/sales', 'ios' => Ios::EurosignCircle, 'android' => AndroidOutlined::EuroSymbol],
        'orders' => ['label' => 'Commandes', 'url' => '/sales/orders', 'ios' => Ios::Bag, 'android' => AndroidOutlined::ShoppingBag],
        'customers' => ['label' => 'Clients', 'url' => '/sales/customers', 'ios' => Ios::Person2, 'android' => AndroidOutlined::Group],
        'carts' => ['label' => 'Paniers abandonnés', 'url' => '/sales/carts', 'ios' => Ios::CartCircle, 'android' => AndroidOutlined::ShoppingCart],
        'goals' => ['label' => 'Objectifs', 'url' => '/sales/goals', 'ios' => Ios::Flag, 'android' => AndroidOutlined::Flag],
        'acquisition' => ['label' => 'Acquisition', 'url' => '/sales/acquisition', 'ios' => Ios::Point3ConnectedTrianglepathDotted, 'android' => AndroidOutlined::Share],
    ];
@endphp
<scroll-view ref="sales-sections" axis="horizontal" :shows-indicators="false" class="w-full -mt-1">
    <row class="gap-2">
        @foreach ($salesSections as $key => $section)
            @php $isActive = $key === $active; @endphp
            <pressable
                ref="sales-section-{{ $key }}"
                class="h-[36] px-[14] items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}"
                @navigate.replace.fade="$section['url']"
                a11y-label="{{ $section['label'] }}"
            >
                <row class="items-center gap-[6]">
                    <native:icon :ios="$section['ios']" :android="$section['android']" :size="15" class="{{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}" />
                    <text font="semibold" class="text-[13] {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $section['label'] }}</text>
                </row>
            </pressable>
        @endforeach
    </row>
</scroll-view>
