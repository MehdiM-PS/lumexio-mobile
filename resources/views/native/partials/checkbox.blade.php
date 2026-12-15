{{-- The iOS selection circle (Mail, Reminders, Photos): an empty ring, filled
with a checkmark once picked. Purely visual: the wrapping pressable carries the
press and the a11y label. Param: $on. --}}
@use('App\Icons\Ios')
@use('App\Icons\AndroidOutlined')
@if ($on)
    <native:icon :ios="Ios::CheckmarkCircleFill" :android="AndroidOutlined::CheckCircle" :size="24" class="text-theme-primary" />
@else
    <native:icon :ios="Ios::Circle" :android="AndroidOutlined::RadioButtonUnchecked" :size="24" class="text-theme-line-strong" />
@endif
