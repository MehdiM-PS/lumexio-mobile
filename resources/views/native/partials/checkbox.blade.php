{{-- The mockups' 24pt rounded checkbox. Purely visual: the wrapping
pressable carries the press and the a11y label. Param: $on. --}}
@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
<column class="h-[24] w-[24] items-center justify-center rounded-[7] {{ $on ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface border-theme-line-strong' }} border-[2]">
    @if ($on)
        <native:icon :ios="Ios::Checkmark" :android="AndroidOutlined::Check" :size="14" class="text-theme-on-primary" />
    @endif
</column>
