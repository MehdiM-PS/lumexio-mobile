@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@php
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $label = 'text-sm text-theme-ink-muted';
    $field = 'w-full py-[14] px-[14] rounded-xl border border-theme-outline bg-theme-surface text-base text-theme-on-surface';
    $totals = $this->totals();
@endphp
{{-- Pushed into a fresh native_root_stack, hence the explicit `back`
(see supplier-form.blade.php). --}}
<top-bar title="{{ $orderId === null ? 'Nouvelle commande' : 'Modifier la commande' }}" back />

<scroll-view fill>
    <column class="w-full px-5 pt-3 pb-6 gap-4">
        <text class="text-[13] leading-[19px] text-theme-ink-muted">Choisissez le fournisseur, ajoutez les produits et ajustez quantités et prix d'achat. La commande est enregistrée en brouillon.</text>

        @if ($lastApiError)
            <row ref="so-form-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="{{ $card }} p-4 gap-[14]">
            <text font="semibold" class="text-base text-theme-on-surface">Informations</text>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Nom de la commande</text>
                <native:bare-text-input ref="so-form-name" native:model="name" placeholder="Ex: Réassort printemps, Commande urgente pièces..." a11y-label="Nom de la commande" class="{{ $field }}" />
            </column>
            <column class="w-full gap-[6]">
                <row class="w-full items-end justify-between">
                    <text font="medium" class="{{ $label }}">Fournisseur</text>
                    <pressable ref="so-form-new-supplier" class="py-1" @press="openSupplierSheet">
                        <text font="semibold" class="text-[13] text-theme-primary-fg">+ Nouveau fournisseur</text>
                    </pressable>
                </row>
                <native:select ref="so-form-supplier" native:model="supplierName" :options="$this->supplierOptions()" a11y-label="Fournisseur" class="w-full" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Livraison prévue</text>
                <native:date-picker ref="so-form-delivery" native:model="expectedDeliveryDate" mode="date" a11y-label="Livraison prévue" />
            </column>
            <column class="w-full gap-[6]">
                <text font="medium" class="{{ $label }}">Notes</text>
                <native:bare-text-input ref="so-form-notes" native:model.blur="notes" placeholder="Instructions ou commentaires..." multiline :min-lines="2" a11y-label="Notes" class="w-full px-[14] py-3 rounded-xl border border-theme-outline bg-theme-surface text-[15] text-theme-on-surface" />
            </column>
        </column>

        <column class="w-full">
            <row class="w-full mb-[10] items-end justify-between">
                <text font="semibold" class="text-base text-theme-on-surface">Produits</text>
                <text class="text-xs text-theme-on-surface-variant">{{ $totals['count'] }} article(s)</text>
            </row>
            <row class="w-full h-[44] items-center gap-[10] rounded-xl border border-theme-outline bg-theme-surface pl-[14] pr-3">
                <native:icon :ios="Ios::Magnifyingglass" :android="AndroidOutlined::Search" :size="18" class="text-theme-on-surface-variant" />
                <native:bare-text-input ref="so-form-search" native:model.debounce.400ms="search" placeholder="Rechercher un produit par nom ou référence..." a11y-label="Ajouter un produit" class="flex-1 text-[15]" />
            </row>
            @if ($results !== [])
                <column ref="so-form-results" class="w-full mt-[6] rounded-xl bg-theme-surface border border-theme-outline shadow-md">
                    @foreach ($results as $index => $result)
                        <pressable ref="so-form-result-{{ $index }}" class="w-full px-3 py-[11]" @press="addResult({{ $index }})">
                            <row class="w-full items-center gap-[10]">
                                <column class="flex-1 gap-0">
                                    <text font="semibold" class="text-sm text-theme-on-surface">{{ $result['name'] }}</text>
                                    <text class="text-xs text-theme-on-surface-variant">{{ $result['reference'] }} · Stock: {{ $result['stock'] }}</text>
                                </column>
                                <column class="h-[30] w-[30] items-center justify-center rounded-[9] bg-theme-primary-soft">
                                    <native:icon :ios="Ios::Plus" :android="AndroidOutlined::Add" :size="16" class="text-theme-primary-fg" />
                                </column>
                            </row>
                        </pressable>
                        @unless ($loop->last)
                            <column class="w-full h-[1] bg-theme-outline" />
                        @endunless
                    @endforeach
                </column>
            @endif

            <column class="w-full mt-3 gap-[10]">
                @forelse ($items as $index => $item)
                    <column ref="so-form-item-{{ $index }}" class="{{ $card }} p-[14]">
                        <row class="w-full items-start gap-[10]">
                            <column class="flex-1 gap-[2]">
                                <text font="semibold" class="text-sm text-theme-on-surface">{{ $item['name'] }}</text>
                                <text class="text-xs text-theme-on-surface-variant">{{ collect(['Réf. '.$item['reference'], filled($item['supplier_reference'] ?? null) ? 'Réf. fourn. '.$item['supplier_reference'] : null, $item['stock'] !== null ? 'Stock '.$item['stock'] : null])->filter()->implode(' · ') }}</text>
                            </column>
                            <pressable ref="so-form-remove-{{ $index }}" class="h-[32] w-[32] items-center justify-center rounded-[9]" @press="removeItem({{ $index }})" a11y-label="Retirer {{ $item['name'] }}">
                                <native:icon :ios="Ios::Trash" :android="AndroidOutlined::Delete" :size="16" class="text-theme-on-surface-variant" />
                            </pressable>
                        </row>
                        <row class="w-full mt-3 items-center gap-[10]">
                            <row class="items-center rounded-xl border border-theme-outline">
                                <pressable ref="so-form-minus-{{ $index }}" class="h-[40] w-[40] items-center justify-center bg-theme-surface-variant" @press="adjustQuantity({{ $index }}, -10)" a11y-label="Diminuer la quantité">
                                    <text font="semibold" class="text-lg text-theme-on-surface">−</text>
                                </pressable>
                                <text ref="so-form-qty-{{ $index }}" font="bold" class="w-[56] text-center text-[15] text-theme-on-surface">{{ $item['quantity'] }}</text>
                                <pressable ref="so-form-plus-{{ $index }}" class="h-[40] w-[40] items-center justify-center bg-theme-surface-variant" @press="adjustQuantity({{ $index }}, 10)" a11y-label="Augmenter la quantité">
                                    <text font="semibold" class="text-lg text-theme-on-surface">+</text>
                                </pressable>
                            </row>
                            <text class="text-xs text-theme-on-surface-variant">× {{ \App\Support\Money::format($item['unit_cost']) }}</text>
                            <spacer />
                            <text font="bold" class="text-[15] text-theme-on-surface">{{ $this->lineTotal($item) }}</text>
                        </row>
                        @if (($item['recommended'] ?? 0) > 0 && $item['recommended'] !== $item['quantity'])
                            <row class="mt-2 items-center gap-[6]">
                                <native:icon :ios="Ios::Sparkles" :android="AndroidOutlined::AutoAwesome" :size="12" class="text-theme-primary-fg" />
                                <text class="text-xs text-theme-primary-fg">Qté recommandée par l'IA : {{ $item['recommended'] }}</text>
                            </row>
                        @endif
                    </column>
                @empty
                    <column ref="so-form-empty" class="w-full items-center rounded-3xl border-theme-line-strong border-[1.5] px-5 py-7">
                        <text class="text-center text-sm text-theme-ink-muted">Recherchez et ajoutez des produits ci-dessus</text>
                    </column>
                @endforelse
            </column>
        </column>

        <native:bottom-sheet ref="so-form-supplier-sheet" :visible="$supplierSheetOpen" detents="large" @dismiss="closeSupplierSheet">
            <column class="w-full px-5 pt-[28] pb-[34]">
                <text font="bold" class="text-xl text-theme-on-surface">Nouveau fournisseur</text>
                <column class="w-full mt-4 gap-3">
                    <column class="w-full gap-[6]">
                        <text font="medium" class="{{ $label }}">Nom</text>
                        <native:bare-text-input ref="so-form-supplier-name" native:model="newSupplierName" placeholder="Nom du fournisseur" a11y-label="Nom" class="{{ $field }}" />
                    </column>
                    <column class="w-full gap-[6]">
                        <text font="medium" class="{{ $label }}">Email</text>
                        <native:bare-text-input ref="so-form-supplier-email" native:model="newSupplierEmail" keyboard="email" placeholder="contact@fournisseur.com" a11y-label="Email" class="{{ $field }}" />
                    </column>
                    <column class="w-full gap-[6]">
                        <text font="medium" class="{{ $label }}">Téléphone</text>
                        <native:bare-text-input ref="so-form-supplier-phone" native:model="newSupplierPhone" keyboard="phone" placeholder="+33 1 23 45 67 89" a11y-label="Téléphone" class="{{ $field }}" />
                    </column>
                </column>
                <row class="w-full mt-[18] gap-[10]">
                    <pressable class="flex-1 h-[50] items-center justify-center rounded-[14] border border-theme-outline bg-theme-surface" @press="closeSupplierSheet">
                        <text font="semibold" class="text-[15] text-theme-on-surface">Annuler</text>
                    </pressable>
                    <pressable ref="so-form-supplier-create" class="flex-1 h-[50] items-center justify-center rounded-full bg-theme-primary" @press="createSupplier">
                        <text font="semibold" class="text-[15] text-theme-on-primary">Créer</text>
                    </pressable>
                </row>
            </column>
        </native:bottom-sheet>
    </column>
</scroll-view>

<native:bottom-bar>
    <column class="w-full px-5 pt-[14] pb-2">
        <row class="w-full gap-2">
            <column class="flex-1">
                <text class="text-[11] text-theme-on-surface-variant">Articles</text>
                <text font="bold" class="text-base text-theme-on-surface">{{ $totals['count'] }}</text>
            </column>
            <column class="flex-1">
                <text class="text-[11] text-theme-on-surface-variant">Quantité totale</text>
                <text font="bold" class="text-base text-theme-on-surface">{{ number_format($totals['quantity'], 0, ',', ' ') }}</text>
            </column>
            <column class="flex-1 items-end">
                <text class="text-[11] text-theme-on-surface-variant">Total HT</text>
                <text ref="so-form-total" font="bold" class="text-lg text-theme-primary-fg">{{ $totals['total'] }}</text>
            </column>
        </row>
        <pressable ref="so-form-save" class="w-full h-[52] mt-3 items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="save">
            @if ($saving)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <row class="items-center gap-2">
                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="18" class="text-theme-on-primary" />
                    <text font="semibold" class="text-base text-theme-on-primary">Enregistrer le brouillon</text>
                </row>
            @endif
        </pressable>
    </column>
</native:bottom-bar>
