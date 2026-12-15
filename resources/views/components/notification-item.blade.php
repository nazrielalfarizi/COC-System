@props(['notification', 'compact' => false])
@php
    [$icon, $tone] = match ($notification->code) {
        'N-01' => ['clipboard-list', 'blue'],
        'N-02' => ['user-check', 'teal'],
        'N-03' => ['file-plus', 'red'],
        'N-04' => ['circle-check', 'green'],
        'N-05' => ['stamp', 'purple'],
        'N-06' => ['check-check', 'green'],
        default => ['bell', 'gray'],
    };
    $createdAt = $notification->created_at->timezone(config('coc.timezone'));
@endphp
<a href="{{ route('notifications.open', $notification) }}" data-no-prefetch
   {{ $attributes->class(['group relative flex items-start gap-3 transition-colors hover:bg-surface-2', $compact ? 'rounded-lg px-2 py-2.5' : 'px-5 py-4']) }}>
    <span class="tone-chip tone-{{ $tone }} {{ $compact ? '' : 'mt-0.5' }}"><x-icon :name="$icon" /></span>
    <span class="min-w-0 flex-1">
        <span @class(['block text-[13px] leading-snug', 'font-medium text-fg' => ! $notification->read_at, 'text-fg-2' => $notification->read_at, 'line-clamp-2' => $compact])>{{ $notification->message }}</span>
        <span class="mt-1 flex items-center gap-2 text-xs text-muted">
            <span class="font-mono text-[11px] text-subtle">{{ $notification->code }}</span>
            <span aria-hidden="true" class="text-subtle">·</span>
            <time datetime="{{ $createdAt->toIso8601String() }}" title="{{ $createdAt->translatedFormat('d M Y H:i') }}">{{ $compact ? $notification->created_at->diffForHumans() : $createdAt->translatedFormat('d M Y, H:i') }}</time>
        </span>
    </span>
    @unless ($notification->read_at)
        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-primary" aria-label="Belum dibaca"></span>
    @endunless
</a>
