@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    // An inset-grouped form: grey captions above cream groups, label leading
    // and control trailing in each row, footnotes under the groups.
    $group = 'w-full rounded-[22] bg-theme-surface';
    $caption = 'px-4 pt-5 pb-[6] text-[13] text-theme-on-surface-variant';
    $footnote = 'px-4 pt-[6] text-[13] leading-[18px] text-theme-on-surface-variant';
    $row = 'w-full items-center gap-3 px-4 py-[12]';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $sheetField = 'flex-1 text-[16] text-theme-on-surface';
    $totals = $this->totals();
@endphp
{{-- Pushed into a fresh native_root_stack, hence the explicit `back`
(see supplier-form.blade.php). --}}
<top-bar title="{{ $orderId === null ? 'Nouvelle commande' : 'Modifier la commande' }}" back />

<scroll-view fill>
    <column class="w-full px-4 pt-2 pb-8">
        @if ($lastApiError)
            <row ref="so-form-error" class="w-full mb-3 items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="{{ $group }}">
            <row class="{{ $row }}">
                <native:bare-text-input ref="so-form-name" native:model="name" placeholder="Nom de la commande (ex : Réassort printemps)" a11y-label="Nom de la commande" class="flex-1 text-[16] text-theme-on-surface" />
            </row>
            <column class="{{ $separator }}" />
            <row class="{{ $row }} py-[7]">
                <text class="flex-1 text-[16] text-theme-on-surface">Livraison prévue</text>
                <native:date-picker ref="so-form-delivery" native:model="expectedDeliveryDate" mode="date" a11y-label="Livraison prévue" />
            </row>
        </column>
        <text class="{{ $footnote }}">La commande est enregistrée en brouillon : rien n'est envoyé au fournisseur.</text>

        <row class="w-full items-center justify-between">
            <text class="{{ $caption }}">Fournisseur</text>
            <pressable ref="so-form-new-supplier" class="pr-4 pt-5 pb-[6]" @press="openSupplierSheet" a11y-label="Nouveau fournisseur">
                <text font="semibold" class="text-[13] text-theme-primary-fg">Nouveau</text>
            </pressable>
        </row>
        <column class="{{ $group }} p-3">
            <native:select ref="so-form-supplier" native:model="supplierName" :options="$this->supplierOptions()" a11y-label="Fournisseur" class="w-full" />
        </column>

        <row class="w-full items-center justify-between">
            <text class="{{ $caption }}">Produits</text>
            <text class="pr-4 pt-5 pb-[6] text-[13] text-theme-on-surface-variant">{{ $totals['count'] }} article(s)</text>
        </row>
        <row class="w-full h-[44] items-center gap-2 rounded-full bg-theme-surface pl-[14] pr-3">
            <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="17" class="text-theme-on-surface-variant" />
            <native:bare-text-input ref="so-form-search" native:model.debounce.400ms="search" placeholder="Ajouter un produit (nom, référence)" a11y-label="Ajouter un produit" class="flex-1 text-[16]" />
        </row>
        @include('native.partials.loading-bar', ['busy' => $searching, 'ref' => 'so-form-search-loading', 'class' => 'mt-[6]'])
        @if ($results !== [])
            <column ref="so-form-results" class="{{ $group }} mt-2">
                @foreach ($results as $index => $result)
                    @unless ($loop->first)
                        <column class="{{ $separator }}" />
                    @endunless
                    <pressable ref="so-form-result-{{ $index }}" class="w-full" @press="addResult({{ $index }})" a11y-label="Ajouter {{ $result['name'] }}">
                        <row class="{{ $row }} py-[10]">
                            <column class="flex-1 gap-0">
                                <text class="text-[16] text-theme-on-surface">{{ $result['name'] }}</text>
                                <text class="text-[13] text-theme-on-surface-variant">{{ $result['reference'] }} · Stock : {{ $result['stock'] }}</text>
                            </column>
                            <native:icon :ios="Ios::PlusCircleFill" :android="AndroidOutlined::AddCircle" :size="24" class="text-theme-primary" />
                        </row>
                    </pressable>
                @endforeach
            </column>
        @endif

        <column class="{{ $group }} mt-3">
            @forelse ($items as $index => $item)
                @unless ($loop->first)
                    <column class="{{ $separator }}" />
                @endunless
                <column ref="so-form-item-{{ $index }}" class="w-full px-4 py-3">
                    <row class="w-full items-start gap-[10]">
                        <column class="flex-1 gap-[2]">
                            <text font="medium" class="text-[16] text-theme-on-surface">{{ $item['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant">{{ collect(['Réf. '.$item['reference'], filled($item['supplier_reference'] ?? null) ? 'Réf. fourn. '.$item['supplier_reference'] : null, $item['stock'] !== null ? 'Stock '.$item['stock'] : null])->filter()->implode(' · ') }}</text>
                        </column>
                        <pressable ref="so-form-remove-{{ $index }}" class="h-[30] w-[30] items-center justify-center" @press="removeItem({{ $index }})" a11y-label="Retirer {{ $item['name'] }}">
                            <native:icon :ios="Ios::MinusCircleFill" :android="AndroidOutlined::RemoveCircle" :size="22" class="text-theme-destructive" />
                        </pressable>
                    </row>
                    <row class="w-full mt-[10] items-center gap-[10]">
                        {{-- A stepper like UIStepper: one capsule split in two. --}}
                        <row class="items-center rounded-full bg-theme-surface-variant">
                            <pressable ref="so-form-minus-{{ $index }}" class="h-[34] w-[44] items-center justify-center" @press="adjustQuantity({{ $index }}, -10)" a11y-label="Diminuer la quantité de 10">
                                <native:icon :ios="Ios::Minus" :android="AndroidOutlined::Remove" :size="15" class="text-theme-on-surface" />
                            </pressable>
                            <text ref="so-form-qty-{{ $index }}" font="semibold" class="w-[48] text-center text-[16] text-theme-on-surface">{{ $item['quantity'] }}</text>
                            <pressable ref="so-form-plus-{{ $index }}" class="h-[34] w-[44] items-center justify-center" @press="adjustQuantity({{ $index }}, 10)" a11y-label="Augmenter la quantité de 10">
                                <native:icon :ios="Ios::Plus" :android="AndroidOutlined::Add" :size="15" class="text-theme-on-surface" />
                            </pressable>
                        </row>
                        <text class="text-[13] text-theme-on-surface-variant">× {{ \App\Support\Money::format($item['unit_cost']) }}</text>
                        <spacer />
                        <text font="display" class="text-[16] tracking-tight text-theme-on-surface">{{ $this->lineTotal($item) }}</text>
                    </row>
                    @if (($item['recommended'] ?? 0) > 0 && $item['recommended'] !== $item['quantity'])
                        <row class="mt-2 items-center gap-[6]">
                            <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="12" class="text-theme-primary-fg" />
                            <text class="text-[13] text-theme-primary-fg">Qté recommandée par l'IA : {{ $item['recommended'] }}</text>
                        </row>
                    @endif
                </column>
            @empty
                <column ref="so-form-empty" class="w-full items-center gap-2 px-5 py-7">
                    <native:icon :ios="Ios::Shippingbox" :android="AndroidOutlined::Inventory2" :size="24" class="text-theme-on-surface-variant" />
                    <text class="text-center text-[15] text-theme-on-surface-variant">Recherchez et ajoutez des produits ci-dessus.</text>
                </column>
            @endforelse
        </column>

        <text class="{{ $caption }}">Notes</text>
        <column class="{{ $group }}">
            <row class="{{ $row }} items-start">
                <native:bare-text-input ref="so-form-notes" native:model.blur="notes" placeholder="Instructions ou commentaires…" multiline :min-lines="2" a11y-label="Notes" class="flex-1 text-[16] text-theme-on-surface" />
            </row>
        </column>

        <native:bottom-sheet ref="so-form-supplier-sheet" :visible="$supplierSheetOpen" detents="medium,large" title="Nouveau fournisseur" close-label="Annuler" @dismiss="closeSupplierSheet">
            <column class="w-full px-4 pt-2 pb-8 gap-4">
                <column class="w-full rounded-[22] bg-theme-surface-variant">
                    <row class="{{ $row }}">
                        <text class="w-[96] text-[16] text-theme-on-surface">Nom</text>
                        <native:bare-text-input ref="so-form-supplier-name" native:model="newSupplierName" placeholder="Nom du fournisseur" a11y-label="Nom" class="{{ $sheetField }}" />
                    </row>
                    <column class="{{ $separator }}" />
                    <row class="{{ $row }}">
                        <text class="w-[96] text-[16] text-theme-on-surface">Email</text>
                        <native:bare-text-input ref="so-form-supplier-email" native:model="newSupplierEmail" keyboard="email" placeholder="contact@fournisseur.com" a11y-label="Email" class="{{ $sheetField }}" />
                    </row>
                    <column class="{{ $separator }}" />
                    <row class="{{ $row }}">
                        <text class="w-[96] text-[16] text-theme-on-surface">Téléphone</text>
                        <native:bare-text-input ref="so-form-supplier-phone" native:model="newSupplierPhone" keyboard="phone" placeholder="+33 1 23 45 67 89" a11y-label="Téléphone" class="{{ $sheetField }}" />
                    </row>
                </column>
                <pressable ref="so-form-supplier-create" class="w-full h-[50] items-center justify-center rounded-full bg-theme-primary" @press="createSupplier">
                    @if ($creatingSupplier)
                        <activity-indicator size="small" :color="theme('on-primary')" />
                    @else
                        <text font="semibold" class="text-[16] text-theme-on-primary">Créer le fournisseur</text>
                    @endif
                </pressable>
            </column>
        </native:bottom-sheet>
    </column>
</scroll-view>

<native:bottom-bar class="glass">
    <row class="w-full items-center gap-3 px-4 pt-3 pb-2">
        <column class="flex-1 gap-0">
            <text ref="so-form-total" font="display" class="text-[19] tracking-tight text-theme-on-background">{{ $totals['total'] }}</text>
            <text class="text-[13] text-theme-on-surface-variant">HT · {{ $totals['count'] }} article(s), {{ number_format($totals['quantity'], 0, ',', ' ') }} unités</text>
        </column>
        <pressable ref="so-form-save" class="h-[46] px-5 items-center justify-center rounded-full bg-theme-primary" @press="save" a11y-label="Enregistrer le brouillon">
            @if ($saving)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-[16] text-theme-on-primary">Enregistrer</text>
            @endif
        </pressable>
    </row>
</native:bottom-bar>
