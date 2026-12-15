<?php

namespace App\NativeComponents\Screens;

use App\NativeComponents\Concerns\HandlesApiErrors;
use App\NativeComponents\Concerns\LoadsFromCache;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

#[Lazy]
class OrderDetail extends NativeComponent
{
    use HandlesApiErrors;
    use LoadsFromCache;

    public array $order = [];

    public function mount(): void
    {
        $this->order = $this->data('order', [
            'id' => (int) $this->param('id'),
            'reference' => '',
        ]);

        $this->loadFromCache();
    }

    /** Bound to pull-to-refresh; always bypasses the short-lived GET cache. */
    public function loadDetail(): void
    {
        $this->bustApiCache();
        $this->fetchInline(fn () => $this->load());
    }

    protected function load(): void
    {
        $this->resetApiError();

        $this->fetchApi(['order' => ['/orders/'.$this->order['id']]], function (array $r): void {
            if ($r['order'] !== null) {
                $this->order = $r['order']['order'];
            }
        });
    }

    /** Drawn under a top bar: NativePHP's spinner, not the tab-screen skeleton. */
    protected function skeletonView(): ?string
    {
        return null;
    }

    public function render(): View
    {
        return view('native.order-detail');
    }
}
