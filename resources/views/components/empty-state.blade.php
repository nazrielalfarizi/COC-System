@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->class('empty') }}>
    <div class="empty-icon"><x-icon :name="$icon" /></div>
    <p class="empty-title">{{ $title }}</p>
    @if ($text)
        <p class="empty-text">{{ $text }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
