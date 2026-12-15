@props(['label', 'value', 'icon', 'href' => null, 'caption' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('card stat') }}>
    <div class="stat-head">
        <span class="stat-label">{{ $label }}</span>
        <span class="stat-icon"><x-icon :name="$icon" /></span>
    </div>
    <div class="stat-value">{{ number_format((int) $value, 0, ',', '.') }}</div>
    <div class="stat-foot">
        <span class="min-w-0 truncate">{{ $caption ?? $slot }}</span>
        @if ($href)
            <x-icon name="arrow-right" class="stat-go" />
        @endif
    </div>
</{{ $tag }}>
