@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@use('App\Support\Money')
@php
    $status = $this->status();
    $orderStatus = $order['status'] ?? null;
    $isCancelled = $orderStatus === 'annulee';
    $items = $this->items();
    $actions = $this->actions();
    $margin = $order['margin'] ?? [];
    $supplierName = $order['supplier']['name'] ?? null;
    $supplierInitials = $supplierName ? mb_strtoupper(collect(preg_split('/[\s&]+/u', $supplierName))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) : '?';
    $card = 'w-full rounded-3xl bg-theme-surface border border-theme-card-line shadow-sm';
    $confirmation = $this->confirmation();
@endphp
{{-- Pushed from the Stock tab into a fresh native_root_stack, hence the
explicit `back` (see supplier-form.blade.php). --}}
<top-bar title="{{ $order['reference'] ?? 'Commande' }}" back>
    <native:top-bar-action id="more" :ios="Ios::Ellipsis" :android="AndroidOutlined::MoreHoriz" label="Plus d'actions" @tap="toggleMenu" />
</top-bar>

<refreshable fill @refresh="loadDetail">
    <column class="w-full px-5 pt-3 pb-6 gap-[14]">
        @if ($lastApiError)
            <row ref="so-detail-error" class="w-full items-center gap-2 rounded-xl bg-theme-danger-soft px-4 py-[10]">
                <text class="flex-1 text-[13] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full">
            <row class="items-center gap-2">
                <text ref="so-detail-reference" class="font-mono text-[13] text-theme-on-surface-variant">{{ $order['reference'] ?? '' }}</text>
                <row ref="so-detail-status" class="items-center gap-[5] rounded-md bg-theme-{{ $status['soft'] }} px-2 py-[2]">
                    <column class="h-[6] w-[6] rounded-full bg-theme-{{ $status['dot'] }}" />
                    <text font="semibold" class="text-xs text-theme-{{ $status['fg'] }}">{{ $status['label'] }}</text>
                </row>
            </row>
            <text font="display" class="mt-[6] text-2xl leading-[1.2] tracking-tight text-theme-on-background">{{ ($order['name'] ?? null) ?: ($order['reference'] ?? '') }}</text>
        </column>

        @if ($isCancelled)
            <column ref="so-detail-cancelled" class="w-full rounded-3xl bg-theme-danger-soft p-[14]">
                <text font="bold" class="text-[13] leading-[19px] text-theme-danger-fg">Commande annulée</text>
                <text class="text-[13] leading-[19px] text-theme-danger-fg">Cette commande n'est plus suivie et son stock attendu a été retiré des prévisions. Vous pouvez la dupliquer ou la supprimer.</text>
            </column>
        @else
            <column ref="so-detail-steps" class="{{ $card }} px-4 pt-[18] pb-[14]" a11y-label="Étapes de la commande">
                <column class="relative w-full h-[28]">
                    <column class="absolute top-[12] left-[14] right-[14] h-[4] rounded-full bg-theme-outline" />
                    <row class="absolute top-[12] left-[14] right-[14] h-[4]">
                        @if ($this->progressPercent() > 0)
                            @include('native.partials.bar-fill', ['percent' => $this->progressPercent(), 'class' => 'h-full rounded-full bg-theme-primary'])
                        @endif
                    </row>
                    <row class="absolute top-0 left-0 right-0 h-[28] justify-between">
                        @foreach ($this->steps() as $step)
                            <column class="h-[28] w-[28] items-center justify-center rounded-full {{ $step['done'] ? 'bg-theme-primary border-theme-primary' : ($step['current'] ? 'bg-theme-surface border-theme-primary' : 'bg-theme-surface border-theme-line-strong') }} border-[3]" a11y-label="{{ $step['label'] }}, {{ $step['done'] ? 'étape terminée' : ($step['current'] ? 'étape en cours' : 'étape à venir') }}">
                                @if ($step['done'])
                                    <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="12" class="text-theme-on-primary" />
                                @endif
                            </column>
                        @endforeach
                    </row>
                </column>
                <row class="w-full mt-2">
                    @foreach ($this->steps() as $step)
                        <text font="{{ $step['current'] ? 'bold' : 'medium' }}" class="flex-1 text-center text-[11] {{ $step['done'] || $step['current'] ? 'text-theme-on-surface' : 'text-theme-on-surface-variant' }}">{{ $step['label'] }}</text>
                    @endforeach
                </row>
            </column>
        @endif

        <row class="{{ $card }} px-4 py-[14] items-center gap-3">
            <column class="h-[42] w-[42] items-center justify-center rounded-xl bg-theme-primary-soft">
                <text font="bold" class="text-sm text-theme-primary-fg">{{ $supplierInitials }}</text>
            </column>
            <column class="flex-1 gap-0">
                <text class="text-xs text-theme-on-surface-variant">Fournisseur</text>
                <text font="semibold" class="text-[15] text-theme-on-surface">{{ $supplierName ?? 'Sans fournisseur' }}</text>
            </column>
            @if (filled($supplier['phone'] ?? null))
                <pressable ref="so-detail-call" class="h-[40] w-[40] items-center justify-center rounded-xl border border-theme-outline" @press="callSupplier" a11y-label="Appeler le fournisseur">
                    <native:icon :ios="Ios::PhoneArrowUpRight" :android="AndroidOutlined::Call" :size="18" class="text-theme-on-surface" />
                </pressable>
            @endif
            @if (filled($supplier['email'] ?? null))
                <pressable ref="so-detail-email" class="h-[40] w-[40] items-center justify-center rounded-xl border border-theme-outline" @press="emailSupplier" a11y-label="Écrire au fournisseur">
                    <native:icon :ios="Ios::Envelope" :android="AndroidOutlined::Mail" :size="18" class="text-theme-on-surface" />
                </pressable>
            @endif
        </row>

        <row class="w-full gap-2">
            <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3">
                <text class="text-[11] text-theme-on-surface-variant">Total HT</text>
                <text ref="so-detail-total" font="bold" class="mt-1 text-base text-theme-on-surface">{{ Money::format($order['total_ht'] ?? 0, 0) }}</text>
            </column>
            <column class="flex-1 rounded-[14] bg-theme-surface border border-theme-card-line shadow-sm p-3">
                <text class="text-[11] text-theme-on-surface-variant">CA estimé HT</text>
                <text font="bold" class="mt-1 text-base text-theme-on-surface">{{ isset($margin['total_revenue_ht']) ? Money::format($margin['total_revenue_ht'], 0) : '—' }}</text>
            </column>
            <column class="flex-1 rounded-[14] bg-theme-success-soft p-3">
                <text class="text-[11] text-theme-success-fg">Marge brute</text>
                <text font="bold" class="mt-1 text-base text-theme-success-fg">{{ isset($margin['margin_euros']) ? Money::format($margin['margin_euros'], 0) : '—' }}</text>
            </column>
        </row>

        <column class="{{ $card }} px-4 py-1">
            @foreach ($this->dates() as $date)
                <row class="w-full justify-between gap-[10] py-[11]">
                    <text class="text-sm text-theme-on-surface-variant">{{ $date['label'] }}</text>
                    <text font="semibold" class="text-sm text-theme-on-surface">{{ $date['value'] }}</text>
                </row>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @endforeach
        </column>

        @if (filled($order['notes'] ?? null))
            <row class="w-full rounded-[14] bg-theme-surface-variant px-[14] py-3">
                <text class="flex-1 text-[13] leading-[19px] text-theme-ink-muted">Notes · {{ $order['notes'] }}</text>
            </row>
        @endif

        <column ref="so-detail-items" class="{{ $card }} px-4 pt-4 pb-[6]">
            <text font="semibold" class="text-base text-theme-on-surface">Articles ({{ count($items) }})</text>
            @foreach ($items as $item)
                <column class="w-full py-3">
                    <row class="w-full justify-between gap-2">
                        <text ref="so-detail-item-{{ $item['id'] }}-name" font="semibold" class="flex-1 text-sm text-theme-on-surface">{{ $item['name'] }}</text>
                        <text font="bold" class="text-sm text-theme-on-surface">{{ $item['total'] }}</text>
                    </row>
                    <text class="mt-[2] text-xs text-theme-on-surface-variant">{{ $item['meta'] }}</text>
                    @if ($item['deleted'])
                        <text ref="so-detail-item-{{ $item['id'] }}-deleted" class="mt-[2] text-xs text-theme-warning-fg">Produit supprimé de la boutique : la réception ne mettra pas son stock à jour.</text>
                    @endif
                    @if ($status['step'] >= 2)
                        <row class="w-full mt-2 items-center gap-[10]">
                            <row class="flex-1 h-[6] rounded-full bg-theme-surface-variant">
                                @if ($item['receivedPercent'] > 0)
                                    @include('native.partials.bar-fill', ['percent' => $item['receivedPercent'], 'class' => 'h-full rounded-full '.($item['complete'] ? 'bg-theme-success' : 'bg-theme-warning')])
                                @endif
                            </row>
                            <text font="semibold" class="text-xs {{ $item['complete'] ? 'text-theme-success-fg' : ($item['received'] > 0 ? 'text-theme-warning-fg' : 'text-theme-on-surface-variant') }}">{{ $item['received'] }} / {{ $item['quantity'] }} reçus</text>
                        </row>
                    @endif
                </column>
                @unless ($loop->last)
                    <column class="w-full h-[1] bg-theme-outline" />
                @endunless
            @endforeach
        </column>

        @if ($this->history() !== [])
            <column class="{{ $card }} p-4">
                <text font="semibold" class="mb-3 text-base text-theme-on-surface">Historique des statuts</text>
                @foreach ($this->history() as $entry)
                    <row class="w-full gap-3">
                        <column class="items-center">
                            <column class="mt-1 h-[10] w-[10] rounded-full {{ $loop->last ? 'bg-theme-primary' : 'bg-theme-line-strong' }}" />
                            @unless ($loop->last)
                                <column class="w-[2] flex-1 my-1 bg-theme-outline" />
                            @endunless
                        </column>
                        <column class="flex-1 pb-[14]">
                            <row class="flex-wrap gap-1">
                                <text font="semibold" class="text-sm text-theme-on-surface">{{ $entry['who'] }}</text>
                                <text class="text-sm text-theme-on-surface">{{ $entry['what'] }}</text>
                                @if ($entry['status'] !== '')
                                    <text font="semibold" class="text-sm text-theme-on-surface">{{ $entry['status'] }}</text>
                                @endif
                            </row>
                            <text class="mt-[2] text-xs text-theme-on-surface-variant">{{ $entry['when'] }}</text>
                        </column>
                    </row>
                @endforeach
            </column>
        @endif

        <native:bottom-sheet ref="so-detail-menu" :visible="$menuOpen" detents="medium" @dismiss="toggleMenu">
            <column class="w-full px-3 pt-[28] pb-[28]">
                @if ($orderStatus === 'brouillon')
                    <pressable ref="so-detail-menu-edit" class="w-full rounded-[10] p-[12]" @press="edit"><text font="medium" class="text-sm text-theme-on-surface">Modifier</text></pressable>
                @endif
                <pressable ref="so-detail-menu-duplicate" class="w-full rounded-[10] p-[12]" @press="duplicate"><text font="medium" class="text-sm text-theme-on-surface">Dupliquer</text></pressable>
                @if (in_array($orderStatus, ['commandee', 'en_cours'], true))
                    <pressable ref="so-detail-menu-cancel" class="w-full rounded-[10] p-[12]" @press="askCancel"><text font="medium" class="text-sm text-theme-danger-fg">Annuler la commande</text></pressable>
                @endif
                @if (in_array($orderStatus, ['brouillon', 'annulee'], true))
                    <pressable ref="so-detail-menu-delete" class="w-full rounded-[10] p-[12]" @press="askDelete"><text font="medium" class="text-sm text-theme-danger-fg">Supprimer</text></pressable>
                @endif
            </column>
        </native:bottom-sheet>

        <native:bottom-sheet ref="so-detail-confirm" :visible="$confirmation !== null" detents="medium" @dismiss="closeConfirm">
            @if ($confirmation)
                <column class="w-full px-5 pt-6 pb-5">
                    <text font="semibold" class="text-lg text-theme-on-surface">{{ $confirmation['title'] }}</text>
                    <text class="mt-2 text-sm leading-[20px] text-theme-ink-muted">{{ $confirmation['text'] }}</text>
                    <row class="w-full mt-5 gap-[10]">
                        <pressable ref="so-detail-confirm-no" class="flex-1 h-[50] items-center justify-center rounded-[14] border border-theme-outline bg-theme-surface" @press="closeConfirm">
                            <text font="semibold" class="text-[15] text-theme-on-surface">Annuler</text>
                        </pressable>
                        <pressable ref="so-detail-confirm-yes" class="flex-1 h-[50] items-center justify-center rounded-full {{ $confirmation['destructive'] ? 'bg-theme-destructive' : 'bg-theme-primary' }}" @press="confirm">
                            <text font="semibold" class="text-[15] text-theme-on-primary">{{ $confirmation['yes'] }}</text>
                        </pressable>
                    </row>
                </column>
            @endif
        </native:bottom-sheet>

        <native:bottom-sheet ref="so-detail-receive" :visible="$receiving" detents="large" @dismiss="closeReceive">
            <column class="w-full px-5 pt-[28] pb-8">
                <text font="bold" class="text-xl text-theme-on-surface">Réception de la commande</text>
                <text class="mt-1 text-[13] text-theme-ink-muted">Saisissez les quantités effectivement reçues pour chaque article.</text>
                @foreach ($items as $item)
                    <row class="w-full items-center gap-[10] py-3">
                        <column class="flex-1 gap-0">
                            <text font="semibold" class="text-sm text-theme-on-surface">{{ $item['name'] }}</text>
                            <text class="text-xs text-theme-on-surface-variant">Commandée {{ $item['quantity'] }} · déjà reçue {{ $item['received'] }}</text>
                        </column>
                        <row class="items-center rounded-[10] border border-theme-outline">
                            <pressable ref="so-receive-{{ $item['id'] }}-minus" class="h-[36] w-[34] items-center justify-center bg-theme-surface-variant" @press="adjustReceived({{ $item['id'] }}, -10)" a11y-label="Moins">
                                <text font="semibold" class="text-base text-theme-on-surface">−</text>
                            </pressable>
                            <text ref="so-receive-{{ $item['id'] }}-value" font="bold" class="w-[44] text-center text-sm text-theme-on-surface">{{ $receivedDraft[$item['id']] ?? $item['quantity'] }}</text>
                            <pressable ref="so-receive-{{ $item['id'] }}-plus" class="h-[36] w-[34] items-center justify-center bg-theme-surface-variant" @press="adjustReceived({{ $item['id'] }}, 10)" a11y-label="Plus">
                                <text font="semibold" class="text-base text-theme-on-surface">+</text>
                            </pressable>
                        </row>
                        <pressable ref="so-receive-{{ $item['id'] }}-all" class="h-[36] px-2 items-center justify-center rounded-full bg-theme-primary-soft" @press="receiveAll({{ $item['id'] }})">
                            <text font="bold" class="text-xs text-theme-primary-fg">Tout</text>
                        </pressable>
                    </row>
                    <column class="w-full h-[1] bg-theme-outline" />
                @endforeach
                <pressable ref="so-receive-confirm" class="w-full h-[52] mt-4 items-center justify-center rounded-full bg-theme-primary" @press="confirmReceive">
                    <text font="semibold" class="text-base text-theme-on-primary">Confirmer la réception</text>
                </pressable>
            </column>
        </native:bottom-sheet>
    </column>
</refreshable>

<native:bottom-bar>
    <row class="w-full gap-[10] px-5 pt-[14] pb-2">
        @if ($actions['secondary'])
            <pressable ref="so-detail-secondary" class="flex-1 h-[52] items-center justify-center rounded-[14] border border-theme-outline bg-theme-surface" @press="{{ $actions['secondary'][1] }}">
                <text font="semibold" class="text-sm text-theme-on-surface">{{ $actions['secondary'][0] }}</text>
            </pressable>
        @endif
        <pressable ref="so-detail-primary" class="flex-1 h-[52] items-center justify-center rounded-full bg-theme-primary shadow-sm" @press="{{ $actions['primary'][1] }}">
            <text font="semibold" class="text-[15] text-theme-on-primary">{{ $actions['primary'][0] }}</text>
        </pressable>
    </row>
</native:bottom-bar>
