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
{{-- iOS filter capsules (as in Photos or Music): the selected one ink, the others cream,
no borders, scrolling sideways under the large title. --}}
<scroll-view ref="sales-sections" axis="horizontal" :shows-indicators="false" class="w-full">
    <row class="gap-2">
        @foreach ($salesSections as $key => $section)
            @php $isActive = $key === $active; @endphp
            <pressable
                ref="sales-section-{{ $key }}"
                class="h-[34] px-[14] items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}"
                @navigate.replace.fade="$section['url']"
                a11y-label="{{ $section['label'] }}{{ $isActive ? ', sélectionné' : '' }}"
            >
                <row class="items-center gap-[6]">
                    <native:icon :ios="$section['ios']" :android="$section['android']" :size="14" class="{{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface-variant' }}" />
                    <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $section['label'] }}</text>
                </row>
            </pressable>
        @endforeach
    </row>
</scroll-view>
