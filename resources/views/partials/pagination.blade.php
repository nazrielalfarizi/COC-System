@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)->values();
    @endphp
    <nav class="pager" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="pg off" aria-disabled="true"><x-icon name="chevron-left" size="16" /><span class="sr-only">Sebelumnya</span></span>
        @else
            <a class="pg" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" size="16" /><span class="sr-only">Sebelumnya</span></a>
        @endif

        @foreach ($pages as $i => $p)
            @if ($i > 0 && $p - $pages[$i - 1] > 1)
                <span class="pg off" aria-hidden="true">…</span>
            @endif
            @if ($p === $current)
                <span class="pg on" aria-current="page">{{ $p }}</span>
            @else
                <a class="pg" href="{{ $paginator->url($p) }}">{{ $p }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pg" href="{{ $paginator->nextPageUrl() }}" rel="next"><x-icon name="chevron-right" size="16" /><span class="sr-only">Berikutnya</span></a>
        @else
            <span class="pg off" aria-disabled="true"><x-icon name="chevron-right" size="16" /><span class="sr-only">Berikutnya</span></span>
        @endif
    </nav>
@endif
