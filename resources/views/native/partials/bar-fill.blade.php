{{-- Percent-width bar fill that slides to its new width when the value
changes. ponytail: the renderer only animates transforms, so the sub-pixel
translate-x tied to the percent pulls the width change into the same
animated transaction on iOS; Android snaps. Params: $percent, $class. --}}
<column width="{{ $percent }}%" class="{{ $class }}" animate-duration="450" animate-easing="ease-out" translate-x="{{ round($percent / 1000, 4) }}" />
