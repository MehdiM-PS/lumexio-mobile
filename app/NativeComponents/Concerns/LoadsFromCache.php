<?php

namespace App\NativeComponents\Concerns;

use App\Models\LocalState;
use App\Services\LumexioApi;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Native\Mobile\Attributes\Poll;

/**
 * Stale-while-revalidate for a screen's data: mount() paints the last data
 * kept on the device instantly (even if expired), then the next poll tick
 * re-runs load() against the network and the figures update in place.
 *
 * The using screen implements load(), the method that fetches everything
 * the screen shows. Marked #[Lazy], it also paints a skeleton the very
 * first time it opens (nothing cached yet); afterwards the cached data
 * paints fast enough that a skeleton would only flash.
 */
trait LoadsFromCache
{
    /** Whether mount() painted expired data that still needs a network reload. */
    protected bool $needsRevalidation = false;

    abstract protected function load(): void;

    protected function loadFromCache(): void
    {
        $this->needsRevalidation = app(LumexioApi::class)->staleWhileRevalidate(fn () => $this->load());

        Cache::forever($this->seenKey(), true);
    }

    public function publishPlaceholder(): void
    {
        if (! Cache::has($this->seenKey())) {
            parent::publishPlaceholder();
        }
    }

    protected function placeholder(): View
    {
        return view('native.skeleton');
    }

    private function seenKey(): string
    {
        return 'lumexio_screen_seen:'.static::class.':'.LocalState::current()->shop_id;
    }

    /**
     * Wakes shortly after the first paint. A no-op unless stale data is
     * showing — then a single network reload, after which it idles again.
     */
    #[Poll(800)]
    public function revalidateStaleData(): void
    {
        if (! $this->needsRevalidation) {
            return;
        }

        $this->needsRevalidation = false;
        app(LumexioApi::class)->fresh(fn () => $this->load());
    }
}
