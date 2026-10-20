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
<scroll-view ref="stock-sections" axis="horizontal" :shows-indicators="false" class="w-full -mt-1">
    <row class="gap-2">
        @foreach ($stockSections as $key => $section)
            @php $isActive = $key === $active; @endphp
            <pressable
                ref="stock-section-{{ $key }}"
                class="h-[36] px-[14] items-center justify-center rounded-full border {{ $isActive ? 'bg-theme-on-surface border-theme-on-surface' : 'bg-theme-surface border-theme-outline' }}"
                @navigate.replace.fade="$section['url']"
                a11y-label="{{ $section['label'] }}"
            >
                <text font="semibold" class="text-[13] {{ $isActive ? 'text-theme-background' : 'text-theme-ink-muted' }}">{{ $section['label'] }}</text>
            </pressable>
        @endforeach
    </row>
</scroll-view>
