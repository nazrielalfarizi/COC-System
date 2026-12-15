@props(['doc', 'link' => true])
{{-- Booking Number dokumen; ditautkan ke detail hanya bila user boleh membuka dokumen itu. Satu baris agar tidak menambah spasi di dalam kalimat. --}}
@if ($link)<a {{ $attributes->class('doc-number') }} href="{{ route('documents.show', $doc) }}">{{ $doc->booking_number }}</a>@else<span {{ $attributes->class('doc-number') }}>{{ $doc->booking_number }}</span>@endif
