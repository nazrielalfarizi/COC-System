@props(['status'])
<span {{ $attributes->class(['badge badge-dot', 'badge-'.(\App\Support\Status::COLORS[$status] ?? 'gray')]) }}>{{ \App\Support\Status::label($status) }}</span>
