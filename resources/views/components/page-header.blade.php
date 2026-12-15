@props(['title', 'description' => null])
<div {{ $attributes->class('page-header') }}>
    <div class="min-w-0 flex-[1_1_20rem]">
        @isset($breadcrumbs)
            <nav class="breadcrumbs" aria-label="Breadcrumb">{{ $breadcrumbs }}</nav>
        @endisset
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)
            <p class="page-description">{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
