<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\Services\LumexioApi;
use App\Support\Money;
use App\Support\SupplierOrderPresenter;
use Carbon\Carbon;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Browser;
use Native\Mobile\Facades\Dialog;

/**
 * Détail commande fournisseur: progress steps, supplier contact, totals and
 * margin, items with received quantities, status history, and the actions
 * the order's state allows (place, ship, receive, cancel, duplicate, delete).
 */
class SupplierOrderDetail extends NativeComponent
{
    use HandlesApiErrors;

    public const PENDING_STATUSES = SupplierOrderPresenter::PENDING;

    public const STEPS = ['Brouillon', 'Commandée', 'En cours', 'Reçue'];

    public array $order = [];

    public array $supplier = [];

    public bool $menuOpen = false;

    /** 'place' | 'cancel' | 'delete' while a confirmation sheet is up. */
    public ?string $confirming = null;

    public bool $receiving = false;

    /** item id → cumulative received quantity being entered. */
    public array $receivedDraft = [];

    public function mount(): void
    {
        $this->order = $this->data('order', [
            'id' => (string) $this->param('id'),
            'reference' => '',
        ]);

        $this->load();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function loadDetail(): void
    {
        $this->bustApiCache();
        $this->load();
    }

    private function load(): void
    {
        $this->resetApiError();

        $data = $this->callApi(fn () => app(LumexioApi::class)->get('/supplier-orders/'.$this->order['id']));

        if ($data !== null) {
            $this->order = $data['order'];
        }

        $supplierId = $this->order['supplier']['id'] ?? null;
        $this->supplier = $supplierId
            ? ($this->callApi(fn () => app(LumexioApi::class)->get('/suppliers/'.$supplierId))['supplier'] ?? [])
            : [];
    }

    public function status(): array
    {
        return SupplierOrderPresenter::status($this->order['status'] ?? null);
    }

    /** @return list<array{label: string, done: bool, current: bool}> */
    public function steps(): array
    {
        $step = $this->status()['step'];

        return array_map(fn (string $label, int $i) => [
            'label' => $label,
            'done' => $i < $step || ($i === 3 && $step >= 3),
            'current' => ! ($i < $step || ($i === 3 && $step >= 3)) && $i === (int) ceil($step),
        ], self::STEPS, array_keys(self::STEPS));
    }

    public function progressPercent(): int
    {
        return (int) round(max(0, min(3, $this->status()['step'])) / 3 * 100);
    }

    /** @return list<array{label: string, value: string}> */
    public function dates(): array
    {
        $created = Carbon::parse($this->order['created_at'] ?? now())->setTimezone(config('app.timezone'));
        $creator = $this->userName(collect($this->order['status_histories'] ?? [])->first()['user'] ?? null);

        return array_values(array_filter([
            ['label' => 'Créée le', 'value' => $created->format('d/m/Y').' à '.$created->format('H:i')],
            $creator ? ['label' => 'Créée par', 'value' => $creator] : null,
            ['label' => 'Livraison prévue', 'value' => filled($this->order['expected_delivery_date'] ?? null) ? Carbon::parse($this->order['expected_delivery_date'])->format('d/m/Y') : '—'],
            ['label' => 'Livrée le', 'value' => filled($this->order['delivered_at'] ?? null) ? Carbon::parse($this->order['delivered_at'])->format('d/m/Y') : '—'],
        ]));
    }

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        return array_map(function (array $item) {
            $quantity = (int) $item['quantity'];
            $received = (int) ($item['received_quantity'] ?? 0);

            return [
                'id' => $item['id'],
                'name' => collect([$item['product_name'] ?? null, $item['variant_name'] ?? null])->filter()->implode(' — ') ?: ($item['supplier_reference'] ?? 'Article'),
                'meta' => collect([
                    $item['variant_reference'] ?? $item['product_reference'] ?? null,
                    $quantity.' × '.Money::format($item['unit_cost'] ?? 0),
                ])->filter()->implode(' · '),
                'total' => Money::format($item['total_cost'] ?? 0, 0),
                'quantity' => $quantity,
                'deleted' => (bool) ($item['targets_deleted_stock'] ?? false),
                'received' => $received,
                'receivedPercent' => $quantity > 0 ? (int) round($received / $quantity * 100) : 0,
                'complete' => $received >= $quantity,
            ];
        }, $this->order['items'] ?? []);
    }

    /** @return list<array{who: string, what: string, status: string, when: string}> */
    public function history(): array
    {
        return array_map(fn (array $entry) => [
            'who' => $this->userName($entry['user'] ?? null) ?? 'Lumexio',
            'what' => $entry['from_status'] === null ? 'a créé la commande' : 'a passé le statut à',
            'status' => $entry['from_status'] === null ? '' : SupplierOrderPresenter::status($entry['to_status'])['label'],
            'when' => Carbon::parse($entry['created_at'])->setTimezone(config('app.timezone'))->format('d/m/Y \à H:i'),
        ], $this->order['status_histories'] ?? []);
    }

    /** The history's `user` is the name (API) — tolerate the {id, name} shape too. */
    private function userName(mixed $user): ?string
    {
        return is_array($user) ? ($user['name'] ?? null) : $user;
    }

    /** Primary / secondary bottom actions for the current status. */
    public function actions(): array
    {
        return match ($this->order['status'] ?? null) {
            'brouillon' => ['primary' => ['Passer commande', 'askPlace'], 'secondary' => ['Modifier', 'edit']],
            'commandee' => ['primary' => ['En cours de livraison', 'markInTransit'], 'secondary' => ['Réception', 'openReceive']],
            'en_cours', 'recue_partielle' => ['primary' => ['Enregistrer une réception', 'openReceive'], 'secondary' => null],
            default => ['primary' => ['Dupliquer la commande', 'duplicate'], 'secondary' => null],
        };
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->order['allowed_transitions'] ?? [], true);
    }

    public function transitionTo(string $status): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/supplier-orders/'.$this->order['id'].'/transition', [
            'status' => $status,
        ]));

        if ($result !== null) {
            $this->confirming = null;
            Dialog::toast(match ($status) {
                'commandee' => 'Commande passée au fournisseur',
                'en_cours' => 'Commande en cours de livraison',
                'annulee' => 'Commande annulée',
                default => 'Statut mis à jour',
            });
            $this->loadDetail();
        }
    }

    public function askPlace(): void
    {
        $this->confirming = 'place';
    }

    public function markInTransit(): void
    {
        $this->transitionTo('en_cours');
    }

    public function toggleMenu(): void
    {
        $this->menuOpen = ! $this->menuOpen;
    }

    public function askCancel(): void
    {
        $this->menuOpen = false;
        $this->confirming = 'cancel';
    }

    public function askDelete(): void
    {
        $this->menuOpen = false;
        $this->confirming = 'delete';
    }

    public function closeConfirm(): void
    {
        $this->confirming = null;
    }

    public function confirm(): void
    {
        match ($this->confirming) {
            'place' => $this->transitionTo('commandee'),
            'cancel' => $this->transitionTo('annulee'),
            'delete' => $this->deleteOrder(),
            default => null,
        };
    }

    /** @return array{title: string, text: string, yes: string, destructive: bool}|null */
    public function confirmation(): ?array
    {
        $who = $this->order['reference'].(isset($this->order['supplier']['name']) ? ' ('.$this->order['supplier']['name'].')' : '');

        return match ($this->confirming) {
            'place' => ['title' => 'Passer la commande au fournisseur ?', 'text' => "La commande {$who} passera au statut « Commandée » et ne pourra plus être modifiée. Ses quantités seront comptées comme stock attendu.", 'yes' => 'Passer commande', 'destructive' => false],
            'cancel' => ['title' => 'Annuler cette commande ?', 'text' => 'Cette action est irréversible. Le stock attendu sera retiré des prévisions.', 'yes' => 'Oui, annuler', 'destructive' => true],
            'delete' => ['title' => 'Supprimer cette commande ?', 'text' => "La commande {$this->order['reference']} sera définitivement supprimée.", 'yes' => 'Oui, supprimer', 'destructive' => true],
            default => null,
        };
    }

    private function deleteOrder(): void
    {
        $this->resetApiError();
        $this->callApi(fn () => app(LumexioApi::class)->delete('/supplier-orders/'.$this->order['id']));

        if ($this->lastApiError === null) {
            Dialog::toast('Commande supprimée');
            $this->back();
        }
    }

    public function openReceive(): void
    {
        $this->receivedDraft = collect($this->order['items'] ?? [])
            ->mapWithKeys(fn (array $item) => [$item['id'] => (int) $item['quantity']])
            ->all();
        $this->receiving = true;
    }

    public function closeReceive(): void
    {
        $this->receiving = false;
    }

    public function adjustReceived(int $itemId, int $delta): void
    {
        $item = collect($this->order['items'] ?? [])->firstWhere('id', $itemId);

        if ($item) {
            $this->receivedDraft[$itemId] = max((int) ($item['received_quantity'] ?? 0), min((int) $item['quantity'], ($this->receivedDraft[$itemId] ?? 0) + $delta));
        }
    }

    public function receiveAll(int $itemId): void
    {
        $item = collect($this->order['items'] ?? [])->firstWhere('id', $itemId);
        $this->receivedDraft[$itemId] = (int) ($item['quantity'] ?? 0);
    }

    public function confirmReceive(): void
    {
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/supplier-orders/'.$this->order['id'].'/receive', [
            'received_quantities' => $this->receivedDraft,
        ]));

        if ($result !== null) {
            $this->receiving = false;
            Dialog::toast(($result['order']['status'] ?? null) === 'recue' ? 'Réception complète enregistrée' : 'Réception partielle enregistrée');
            $this->loadDetail();
        }
    }

    /** Kept for the existing "Tout reçu" flow: every line received in full. */
    public function markFullyReceived(): void
    {
        $this->openReceive();
        $this->confirmReceive();
    }

    public function duplicate(): void
    {
        $this->menuOpen = false;
        $this->resetApiError();

        $result = $this->callApi(fn () => app(LumexioApi::class)->post('/supplier-orders/'.$this->order['id'].'/duplicate'));

        if ($result !== null) {
            Dialog::toast('Commande dupliquée en brouillon');
            $this->navigate('/supplier-orders/'.$result['order']['id'], ['order' => $result['order']]);
        }
    }

    public function edit(): void
    {
        $this->menuOpen = false;
        $this->navigate('/supplier-orders/'.$this->order['id'].'/edit');
    }

    public function callSupplier(): void
    {
        if (filled($this->supplier['phone'] ?? null)) {
            Browser::open('tel:'.preg_replace('/[^\d+]/', '', $this->supplier['phone']));
        }
    }

    public function emailSupplier(): void
    {
        if (filled($this->supplier['email'] ?? null)) {
            Browser::open('mailto:'.$this->supplier['email'].'?subject='.rawurlencode('Commande '.$this->order['reference']));
        }
    }

    public function render(): View
    {
        return view('native.supplier-order-detail');
    }
}
