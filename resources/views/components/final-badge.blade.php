@props(['value'])
@if ($value)
    <span {{ $attributes->class(['badge', 'badge-'.$value]) }}>{{ strtoupper($value) }}</span>
@else
    <span class="text-subtle">–</span>
@endif
