<?php

namespace App\NativeComponents\Screens;

use App\Models\LocalState;
use App\NativeComponents\Concerns\HandlesApiErrors;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class SupplierForm extends NativeComponent
{
    use HandlesApiErrors;

    public ?int $supplierId = null;

    public string $name = '';

    public string $contactName = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $notes = '';

    /** Delivery lead time in days; empty keeps the 15-day default. */
    public string $leadTimeDays = '';

    public bool $loading = false;

    public function mount(): void
    {
        // Two distinct routes map here: '/suppliers/create' (no {id} segment,
        // so param('id') is null) and '/suppliers/{id}' (edit).
        $idParam = $this->param('id');
        $this->supplierId = $idParam !== null ? (int) $idParam : null;

        $supplier = $this->data('supplier');
        if ($supplier !== null) {
            $this->name = $supplier['name'] ?? '';
            $this->contactName = $supplier['contact_name'] ?? '';
            $this->email = $supplier['email'] ?? '';
            $this->phone = $supplier['phone'] ?? '';
            $this->address = $supplier['address'] ?? '';
            $this->notes = $supplier['notes'] ?? '';
            $this->leadTimeDays = (string) ($supplier['lead_time_days'] ?? '');
        }
    }

    public function submit(): void
    {
        $this->resetApiError();

        $body = [
            'name' => $this->name,
            'contact_name' => $this->contactName ?: null,
            'email' => $this->email ?: null,
            'phone' => $this->phone ?: null,
            'address' => $this->address ?: null,
            'notes' => $this->notes ?: null,
            'lead_time_days' => filled($this->leadTimeDays) ? (int) $this->leadTimeDays : null,
        ];

        if ($this->supplierId === null) {
            $body['shop_id'] = LocalState::current()->shop_id;
        }

        $this->sendApi(
            $this->supplierId === null ? 'post' : 'patch',
            $this->supplierId === null ? '/suppliers' : '/suppliers/'.$this->supplierId,
            $body,
            function (?array $result): void {
                if ($result !== null) {
                    $this->back();
                }
            },
            'loading',
        );
    }

    public function render(): View
    {
        return view('native.supplier-form');
    }
}
