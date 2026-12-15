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
    $card = 'w-full rounded-[22] bg-theme-surface';
    $caption = 'px-4 pt-2 text-[13] text-theme-on-surface-variant';
    $separator = 'h-[1] ml-4 bg-theme-outline';
    $confirmation = $this->confirmation();
@endphp
{{-- Pushed from the Stock tab into a fresh native_root_stack, hence the
explicit `back` (see supplier-form.blade.php). --}}
{{-- The "…" button opens the system pull-down menu (its children render as
a SwiftUI Menu on iOS), as Mail's or Files' "More" does. --}}
<top-bar title="{{ $order['reference'] ?? 'Commande' }}" back>
    <native:top-bar-action id="more" :ios="Ios::EllipsisCircle" :android="AndroidOutlined::MoreHoriz" label="Plus d'actions">
        @if ($orderStatus === 'brouillon')
            <native:top-bar-action id="menu-edit" label="Modifier" :ios="Ios::Pencil" :android="AndroidOutlined::Edit" @tap="edit" />
        @endif
        <native:top-bar-action id="menu-duplicate" label="Dupliquer" :ios="Ios::PlusSquareOnSquare" :android="AndroidOutlined::ContentCopy" @tap="duplicate" />
        @if (in_array($orderStatus, ['commandee', 'en_cours'], true))
            <native:top-bar-action id="menu-cancel" label="Annuler la commande" :ios="Ios::XmarkCircle" :android="AndroidOutlined::Cancel" destructive @tap="askCancel" />
        @endif
        @if (in_array($orderStatus, ['brouillon', 'annulee'], true))
            <native:top-bar-action id="menu-delete" label="Supprimer" :ios="Ios::Trash" :android="AndroidOutlined::Delete" destructive @tap="askDelete" />
        @endif
    </native:top-bar-action>
</top-bar>

<refreshable fill @refresh="loadDetail">
    <column class="w-full px-4 pt-2 pb-8 gap-3">
        @include('native.partials.loading-bar', ['busy' => $loading, 'ref' => 'so-detail-loading', 'class' => '-mb-3'])

        @if ($lastApiError)
            <row ref="so-detail-error" class="w-full items-center gap-[10] rounded-[16] bg-theme-danger-soft px-4 py-3">
                <native:icon :ios="Ios::ExclamationmarkCircleFill" :android="AndroidOutlined::Error" :size="17" class="text-theme-danger-fg" />
                <text class="flex-1 text-[15] text-theme-danger-fg">{{ $lastApiError }}</text>
            </row>
        @endif

        <column class="w-full">
            <row class="items-center gap-2">
                <text ref="so-detail-reference" class="font-mono text-[13] text-theme-on-surface-variant">{{ $order['reference'] ?? '' }}</text>
                <row ref="so-detail-status" class="items-center gap-[5] rounded-full bg-theme-{{ $status['soft'] }} px-2 py-[3]">
                    <column class="h-[6] w-[6] rounded-full bg-theme-{{ $status['dot'] }}" />
                    <text font="semibold" class="text-[12] text-theme-{{ $status['fg'] }}">{{ $status['label'] }}</text>
                </row>
            </row>
            <text font="display" class="mt-[6] text-[26] leading-[31px] tracking-tight text-theme-on-background">{{ ($order['name'] ?? null) ?: ($order['reference'] ?? '') }}</text>
        </column>

        @if ($isCancelled)
            <column ref="so-detail-cancelled" class="w-full gap-1 rounded-[22] bg-theme-danger-soft p-4">
                <text font="semibold" class="text-[15] leading-[20px] text-theme-danger-fg">Commande annulée</text>
                <text class="text-[15] leading-[20px] text-theme-danger-fg">Cette commande n'est plus suivie et son stock attendu a été retiré des prévisions. Vous pouvez la dupliquer ou la supprimer.</text>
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
                        <text font="{{ $step['current'] ? 'bold' : 'medium' }}" class="flex-1 text-center text-[12] {{ $step['done'] || $step['current'] ? 'text-theme-on-surface' : 'text-theme-on-surface-variant' }}">{{ $step['label'] }}</text>
                    @endforeach
                </row>
            </column>
        @endif

        <row class="{{ $card }} px-4 py-3 items-center gap-3">
            <column class="h-[42] w-[42] items-center justify-center rounded-full bg-theme-primary-soft">
                <text font="bold" class="text-[14] text-theme-primary-fg">{{ $supplierInitials }}</text>
            </column>
            <column class="flex-1 gap-0">
                <text class="text-[13] text-theme-on-surface-variant">Fournisseur</text>
                <text font="medium" class="text-[16] text-theme-on-surface">{{ $supplierName ?? 'Sans fournisseur' }}</text>
            </column>
            @if (filled($supplier['phone'] ?? null))
                <pressable ref="so-detail-call" class="h-[38] w-[38] items-center justify-center rounded-full bg-theme-surface-variant" @press="callSupplier" a11y-label="Appeler le fournisseur">
                    <native:icon :ios="Ios::PhoneFill" :android="AndroidOutlined::Call" :size="16" class="text-theme-primary-fg" />
                </pressable>
            @endif
            @if (filled($supplier['email'] ?? null))
                <pressable ref="so-detail-email" class="h-[38] w-[38] items-center justify-center rounded-full bg-theme-surface-variant" @press="emailSupplier" a11y-label="Écrire au fournisseur">
                    <native:icon :ios="Ios::EnvelopeFill" :android="AndroidOutlined::Mail" :size="16" class="text-theme-primary-fg" />
                </pressable>
            @endif
        </row>

        <row class="w-full gap-2">
            <column class="flex-1 rounded-[18] bg-theme-surface p-3">
                <text class="text-[12] text-theme-on-surface-variant">Total HT</text>
                <text ref="so-detail-total" font="display" class="mt-1 text-[17] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ Money::format($order['total_ht'] ?? 0, 0) }}</text>
            </column>
            <column class="flex-1 rounded-[18] bg-theme-surface p-3">
                <text class="text-[12] text-theme-on-surface-variant">CA estimé HT</text>
                <text font="display" class="mt-1 text-[17] tracking-tight text-theme-on-surface" :max-lines="1" min-scale="0.6">{{ isset($margin['total_revenue_ht']) ? Money::format($margin['total_revenue_ht'], 0) : '—' }}</text>
            </column>
            <column class="flex-1 rounded-[18] bg-[#D4F25C] p-3">
                <text class="text-[12] text-[#17170F]">Marge brute</text>
                <text font="display" class="mt-1 text-[17] tracking-tight text-[#17170F]" :max-lines="1" min-scale="0.6">{{ isset($margin['margin_euros']) ? Money::format($margin['margin_euros'], 0) : '—' }}</text>
            </column>
        </row>

        <column class="{{ $card }}">
            @foreach ($this->dates() as $date)
                @unless ($loop->first)
                    <column class="{{ $separator }}" />
                @endunless
                <row class="w-full justify-between gap-[10] px-4 py-[11]">
                    <text class="text-[16] text-theme-on-surface">{{ $date['label'] }}</text>
                    <text class="text-[16] text-theme-on-surface-variant">{{ $date['value'] }}</text>
                </row>
            @endforeach
        </column>

        @if (filled($order['notes'] ?? null))
            <text class="{{ $caption }}">Notes</text>
            <row class="{{ $card }} px-4 py-3">
                <text class="flex-1 text-[15] leading-[20px] text-theme-on-surface">{{ $order['notes'] }}</text>
            </row>
        @endif

        <text class="{{ $caption }}">Articles ({{ count($items) }})</text>
        <column ref="so-detail-items" class="{{ $card }}">
            @foreach ($items as $item)
                @unless ($loop->first)
                    <column class="{{ $separator }}" />
                @endunless
                <column class="w-full px-4 py-3">
                    <row class="w-full justify-between gap-2">
                        <text ref="so-detail-item-{{ $item['id'] }}-name" font="medium" class="flex-1 text-[16] text-theme-on-surface">{{ $item['name'] }}</text>
                        <text font="semibold" class="text-[16] text-theme-on-surface">{{ $item['total'] }}</text>
                    </row>
                    <text class="mt-[2] text-[13] text-theme-on-surface-variant">{{ $item['meta'] }}</text>
                    @if ($item['deleted'])
                        <text ref="so-detail-item-{{ $item['id'] }}-deleted" class="mt-[2] text-[13] text-theme-warning-fg">Produit supprimé de la boutique : la réception ne mettra pas son stock à jour.</text>
                    @endif
                    @if ($status['step'] >= 2)
                        <row class="w-full mt-2 items-center gap-[10]">
                            <row class="flex-1 h-[6] rounded-full bg-theme-surface-variant">
                                @if ($item['receivedPercent'] > 0)
                                    @include('native.partials.bar-fill', ['percent' => $item['receivedPercent'], 'class' => 'h-full rounded-full '.($item['complete'] ? 'bg-theme-success' : 'bg-theme-warning')])
                                @endif
                            </row>
                            <text font="semibold" class="text-[13] {{ $item['complete'] ? 'text-theme-success-fg' : ($item['received'] > 0 ? 'text-theme-warning-fg' : 'text-theme-on-surface-variant') }}">{{ $item['received'] }} / {{ $item['quantity'] }} reçus</text>
                        </row>
                    @endif
                </column>
            @endforeach
        </column>

        @if ($this->history() !== [])
            <text class="{{ $caption }}">Historique des statuts</text>
            <column class="{{ $card }} p-4">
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
                                <text font="semibold" class="text-[15] text-theme-on-surface">{{ $entry['who'] }}</text>
                                <text class="text-[15] text-theme-on-surface">{{ $entry['what'] }}</text>
                                @if ($entry['status'] !== '')
                                    <text font="semibold" class="text-[15] text-theme-on-surface">{{ $entry['status'] }}</text>
                                @endif
                            </row>
                            <text class="mt-[2] text-[13] text-theme-on-surface-variant">{{ $entry['when'] }}</text>
                        </column>
                    </row>
                @endforeach
            </column>
        @endif

        {{-- An action sheet: the question, the action, then Annuler under it. --}}
        <native:bottom-sheet ref="so-detail-confirm" :visible="$confirmation !== null" detents="fit" :title="$confirmation['title'] ?? ''" close-label="Annuler" @dismiss="closeConfirm">
            @if ($confirmation)
                <column class="w-full px-4 pt-1 pb-6 gap-2">
                    <text class="px-1 pb-2 text-[15] leading-[21px] text-theme-ink-muted">{{ $confirmation['text'] }}</text>
                    <pressable ref="so-detail-confirm-yes" class="w-full h-[50] items-center justify-center rounded-full {{ $confirmation['destructive'] ? 'bg-theme-destructive' : 'bg-theme-primary' }}" @press="confirm">
                        @if ($working)
                            <activity-indicator size="small" :color="theme('on-primary')" />
                        @else
                            <text font="semibold" class="text-[16] text-theme-on-primary">{{ $confirmation['yes'] }}</text>
                        @endif
                    </pressable>
                    <pressable ref="so-detail-confirm-no" class="w-full h-[44] items-center justify-center" @press="closeConfirm">
                        <text font="semibold" class="text-[16] text-theme-primary-fg">Annuler</text>
                    </pressable>
                </column>
            @endif
        </native:bottom-sheet>

        <native:bottom-sheet ref="so-detail-receive" :visible="$receiving" detents="large" title="Réception" close-label="Fermer" @dismiss="closeReceive">
            <native:scroll-view class="w-full h-full">
            <column class="w-full px-4 pt-1 pb-8">
                <text class="px-1 pb-3 text-[15] leading-[20px] text-theme-ink-muted">Saisissez les quantités effectivement reçues pour chaque article.</text>
                <column class="w-full rounded-[22] bg-theme-surface-variant">
                @foreach ($items as $item)
                    @unless ($loop->first)
                        <column class="{{ $separator }}" />
                    @endunless
                    <row class="w-full items-center gap-[10] px-4 py-3">
                        <column class="flex-1 gap-0">
                            <text font="medium" class="text-[16] text-theme-on-surface">{{ $item['name'] }}</text>
                            <text class="text-[13] text-theme-on-surface-variant">Commandée {{ $item['quantity'] }} · déjà reçue {{ $item['received'] }}</text>
                        </column>
                        <row class="items-center rounded-full bg-theme-surface">
                            <pressable ref="so-receive-{{ $item['id'] }}-minus" class="h-[32] w-[38] items-center justify-center" @press="adjustReceived({{ $item['id'] }}, -10)" a11y-label="Diminuer de 10">
                                <native:icon :ios="Ios::Minus" :android="AndroidOutlined::Remove" :size="14" class="text-theme-on-surface" />
                            </pressable>
                            <text ref="so-receive-{{ $item['id'] }}-value" font="semibold" class="w-[42] text-center text-[16] text-theme-on-surface">{{ $receivedDraft[$item['id']] ?? $item['quantity'] }}</text>
                            <pressable ref="so-receive-{{ $item['id'] }}-plus" class="h-[32] w-[38] items-center justify-center" @press="adjustReceived({{ $item['id'] }}, 10)" a11y-label="Augmenter de 10">
                                <native:icon :ios="Ios::Plus" :android="AndroidOutlined::Add" :size="14" class="text-theme-on-surface" />
                            </pressable>
                        </row>
                        <pressable ref="so-receive-{{ $item['id'] }}-all" class="h-[32] px-[10] items-center justify-center rounded-full bg-theme-surface" @press="receiveAll({{ $item['id'] }})" a11y-label="Tout recevoir pour {{ $item['name'] }}">
                            <text font="semibold" class="text-[14] text-theme-primary-fg">Tout</text>
                        </pressable>
                    </row>
                @endforeach
                </column>
                <pressable ref="so-receive-confirm" class="w-full h-[50] mt-4 items-center justify-center rounded-full bg-theme-primary" @press="confirmReceive">
                    @if ($working)
                        <activity-indicator size="small" :color="theme('on-primary')" />
                    @else
                        <text font="semibold" class="text-[16] text-theme-on-primary">Confirmer la réception</text>
                    @endif
                </pressable>
            </column>
            </native:scroll-view>
        </native:bottom-sheet>
    </column>
</refreshable>

<native:bottom-bar class="glass">
    <row class="w-full gap-[10] px-4 pt-3 pb-2">
        @if ($actions['secondary'])
            <pressable ref="so-detail-secondary" class="flex-1 h-[50] items-center justify-center rounded-full bg-theme-surface" @press="{{ $actions['secondary'][1] }}">
                <text font="semibold" class="text-[16] text-theme-on-surface">{{ $actions['secondary'][0] }}</text>
            </pressable>
        @endif
        <pressable ref="so-detail-primary" class="flex-1 h-[50] items-center justify-center rounded-full bg-theme-primary" @press="{{ $actions['primary'][1] }}">
            @if ($working)
                <activity-indicator size="small" :color="theme('on-primary')" />
            @else
                <text font="semibold" class="text-[16] text-theme-on-primary">{{ $actions['primary'][0] }}</text>
            @endif
        </pressable>
    </row>
</native:bottom-bar>
