@php
    // Stock's section chips (mockup: "Sections stock"), each its own screen
    // under /stock so the Stock tab stays highlighted. Param: $active.
    $stockSections = [
        'stock' => ['label' => 'Stock', 'url' => '/stock'],
        'restock' => ['label' => 'Réappro', 'url' => '/stock/restock'],
        'supplier-orders' => ['label' => 'Commandes fournisseurs', 'url' => '/stock/supplier-orders'],
        'trends' => ['label' => 'Tendances de stock', 'url' => '/stock/trends'],
        'suppliers' => ['label' => 'Fournisseurs', 'url' => '/stock/suppliers'],
    ];
@endphp
{{-- The same iOS filter capsules as Ventes (partials/sales-sections): ink for the
section on screen, cream for the others. --}}
<scroll-view ref="stock-sections" axis="horizontal" :shows-indicators="false" class="w-full">
    <row class="gap-2">
        @foreach ($stockSections as $key => $section)
            @php $isActive = $key === $active; @endphp
            <pressable
                ref="stock-section-{{ $key }}"
                class="h-[34] px-[14] items-center justify-center rounded-full {{ $isActive ? 'bg-theme-on-surface' : 'bg-theme-surface' }}"
                @navigate.replace.fade="$section['url']"
                a11y-label="{{ $section['label'] }}{{ $isActive ? ', sélectionné' : '' }}"
            >
                <text font="{{ $isActive ? 'semibold' : 'medium' }}" class="text-[14] {{ $isActive ? 'text-theme-surface' : 'text-theme-on-surface' }}">{{ $section['label'] }}</text>
            </pressable>
        @endforeach
    </row>
</scroll-view>
