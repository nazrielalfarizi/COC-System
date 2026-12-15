@props(['p'])
<div {{ $attributes->class('min-w-32') }} title="{{ $p['done'] }}/{{ $p['total'] }} pertanyaan wajib terjawab">
    <div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $p['percent'] }}" aria-label="Progres pengisian">
        <span style="width: {{ $p['percent'] }}%"></span>
    </div>
    <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-muted">
        <span class="font-medium text-fg-2 tabular-nums">{{ $p['percent'] }}%</span>
        <span class="tabular-nums">{{ $p['done'] }}/{{ $p['total'] }}</span>
    </div>
</div>
