<?php

namespace App\NativeComponents\Concerns;

/**
 * Lets a screen's segmented controls (`<native:button-group>`) and tab rows
 * work under Jump. The Jump app reports their change (wire event type 13,
 * TAB_CHANGE) as `{"index": n}`, but NativeComponent reads the picked
 * segment from `value` and falls back to 0, so every tap there arrived as
 * the first segment. Copying `index` into `value` before the framework
 * handles the event fixes it; an event that already carries `value` is left
 * alone. Child components' events pass through the screen first, so this
 * covers them too.
 */
trait AcceptsIndexedTabChanges
{
    /** Wire event type of a segmented control or tab row change. */
    private const TAB_CHANGE_EVENT = 13;

    /** @param array{type?: int, callback_id?: int, value?: mixed, index?: int} $event */
    protected function dispatchUiEvent(array $event): void
    {
        if (($event['type'] ?? null) === self::TAB_CHANGE_EVENT && ! isset($event['value']) && isset($event['index'])) {
            $event['value'] = $event['index'];
        }

        parent::dispatchUiEvent($event);
    }
}
