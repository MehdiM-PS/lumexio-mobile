<?php

namespace App\NativeComponents\Concerns;

use App\Models\LocalState;
use App\Services\LumexioApi;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Native\Mobile\Edge\Element;

/**
 * Stale-while-revalidate for a screen's data: mount() paints the last data
 * kept on the device instantly (even if expired), then re-runs load()
 * once against the network on the background lane and the figures update
 * in place.
 *
 * No #[Poll] does this: a poll re-renders and republishes the whole screen
 * on every tick, for as long as the screen lives, which makes long lists
 * stutter while they scroll.
 *
 * The using screen implements load(), the method that fetches everything
 * the screen shows through fetchApi() (HandlesApiErrors). Marked #[Lazy],
 * it paints a placeholder while mount() waits on the network — only when
 * the requests its last visit made have nothing cached (first visit, a
 * new day's dates, a pull-to-refresh since); with data to show, it paints
 * that at once and a placeholder would only flash.
 */
trait LoadsFromCache
{
    abstract protected function load(): void;

    protected function loadFromCache(): void
    {
        $servedStale = false;

        $requests = $this->recordingRequests(function () use (&$servedStale): void {
            $this->fetchInline(function () use (&$servedStale): void {
                $servedStale = app(LumexioApi::class)->staleWhileRevalidate(fn () => $this->load());
            });
        });

        Cache::forever($this->visitKey(), $requests);

        // Expired figures stay up, with no loading state, until the network
        // answers on the background lane.
        if ($servedStale) {
            $this->fetchSilently(fn () => app(LumexioApi::class)->fresh(fn () => $this->load()));
        }
    }

    public function publishPlaceholder(): void
    {
        $requests = Cache::get($this->visitKey());

        if (! is_array($requests) || ! app(LumexioApi::class)->hasCached($requests)) {
            parent::publishPlaceholder();
        }
    }

    /**
     * The loading frame: the tab-screen skeleton by default; screens drawn
     * under a top bar (details, forms) return null from skeletonView() and
     * get NativePHP's spinner inside their own chrome.
     */
    protected function placeholder(): Element|View
    {
        $skeleton = $this->skeletonView();

        return $skeleton === null ? parent::placeholder() : view($skeleton);
    }

    protected function skeletonView(): ?string
    {
        return 'native.skeleton';
    }

    /** Where the requests of this screen's last visit are kept, per shop and route. */
    private function visitKey(): string
    {
        return 'lumexio_screen_requests:'.static::class.':'.md5(serialize($this->nativeParams)).':'.LocalState::current()->shop_id;
    }
}
